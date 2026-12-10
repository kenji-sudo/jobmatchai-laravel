<?php

namespace App\Http\Controllers;

use App\Models\Alumnus;
use App\Models\EmploymentHistory;
use App\Services\Academic\AcademicRecords;
use App\Services\PrivateFiles;
use App\Services\Resume\ResumePipeline;
use App\Services\Resume\ResumeReview;
use App\Support\AcademicPrograms;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/** Alumni profile, alumni resume and employment history (C# web WorkflowController + RoleToolsController). */
class AlumniController extends Controller
{
    public function __construct(private PrivateFiles $files, private ResumePipeline $resumes) {}

    private function draftKey(): string
    {
        return 'resume-draft:'.str_replace('-', '', $this->me()->id);
    }

    private function own(): ?Alumnus
    {
        return Alumnus::query()->where('user_id', $this->me()->id)->first();
    }

    private static function philippineYear(): int
    {
        return now('Asia/Manila')->year;
    }

    /** Suggest missing fields from the resume (C# AlumniResumeSuggestions.FillMissing); never overwrites saved values. */
    public static function suggestions(array $form, ?string $text, ?string $registeredName): array
    {
        if (trim((string) $text) === '' || ResumeReview::nameDiffers(ResumeReview::nameCandidate($text), $registeredName)) {
            return $form;
        }
        $sections = ResumeReview::extract($text);
        $education = implode("\n", $sections['Education']);
        $programs = [];
        foreach (AcademicPrograms::ALL as $code => $name) {
            if ($code !== 'OTHER' && (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($code, '/').'(?![\p{L}\p{N}])/iu', $education)
                || stripos($education, $name) !== false || (str_starts_with($name, 'BS ') && stripos($education, 'Bachelor of Science in '.substr($name, 3)) !== false))) {
                $programs[] = $code;
            }
        }
        preg_match_all('/^\s*(?:graduated|graduation year|year graduated|date graduated|class of)\s*[:–-]?\s*((?:19|20)\d{2})\b/imu', $education, $m);
        $years = array_values(array_unique(array_filter(array_map('intval', $m[1]), fn ($y) => $y <= self::philippineYear())));
        $summary = mb_substr(implode("\n", array_merge($sections['Professional summary'], $sections['Skills'])), 0, 2000);
        if (trim((string) $form['program']) === '' && count($programs) === 1) {
            $form['program'] = $programs[0];
        }
        if (! $form['graduation_year'] && count($years) === 1) {
            $form['graduation_year'] = $years[0];
        }
        if (trim((string) $form['summary']) === '' && $summary !== '') {
            $form['summary'] = $summary;
        }

        return $form;
    }

    private function resumeTextForReview(Request $request, ?Alumnus $profile): ?string
    {
        $text = $profile?->ResumeText ?: $request->session()->get($this->draftKey());
        if (trim((string) $text) === '' && ($file = $this->files->getResume($this->me()->id))) {
            try {
                $text = $this->resumes->readArchived($file, $this->me());
                $request->session()->put($this->draftKey(), $text);
            } catch (RuntimeException) {
                $text = null;
            }
        }

        return $text;
    }

    public function profile(Request $request)
    {
        $p = $this->own();
        $form = ['program' => $p?->program ?? '', 'graduation_year' => $p ? Carbon::parse($p->graduation_year)->year : 0,
            'employer' => $p?->current_employer, 'position' => $p?->current_position, 'summary' => $p?->SkillsSummary];
        $suggested = self::suggestions($form, $this->resumeTextForReview($request, $p), $this->me()->full_name);

        return view('alumni.profile', ['form' => $suggested, 'suggested' => $suggested !== $form, 'maxYear' => self::philippineYear()]);
    }

    public function saveProfile(Request $request, AcademicRecords $academic)
    {
        $v = validator($request->all(), [
            'Program' => ['required', 'string', 'max:100'],
            'GraduationYear' => ['required', 'integer', 'between:1000,'.self::philippineYear()],
            'CurrentEmployer' => ['nullable', 'string', 'max:100'],
            'CurrentPosition' => ['nullable', 'string', 'max:50'],
            'SkillsSummary' => ['nullable', 'string', 'max:2000'],
        ], ['GraduationYear.between' => 'Year graduated cannot be in the future.']);
        if ($v->fails()) {
            return back()->withErrors($v)->withInput();
        }
        $me = $this->me();
        $p = $this->own();
        $created = ! $p;
        $p ??= new Alumnus(['user_id' => $me->id]);
        $year = (int) $request->input('GraduationYear');
        $p->program = trim($request->input('Program'));
        if (! $p->exists || Carbon::parse($p->graduation_year)->year !== $year) {
            $p->graduation_year = $year.'-01-01';
        }
        $p->current_employer = $request->filled('CurrentEmployer') ? trim($request->input('CurrentEmployer')) : null;
        $p->current_position = $request->filled('CurrentPosition') ? trim($request->input('CurrentPosition')) : null;
        $p->SkillsSummary = $request->filled('SkillsSummary') ? trim($request->input('SkillsSummary')) : null;
        // A graduate listed in the registrar's records gets program and graduation year from them.
        $graduates = \App\Models\AcademicRecord::query()->where('graduated', true)->get()->filter(fn ($r) => AcademicRecords::samePerson($r, $me))->take(2);
        if ($graduates->count() === 1) {
            $record = $graduates->first();
            $p->program = AcademicPrograms::canonical($record->program);
            if ($record->graduation_date) {
                $p->graduation_year = $record->graduation_date->year.'-01-01';
            }
        }
        $p->save();
        $message = 'Your alumni profile was saved.';
        if ($created && ($file = $this->files->getResume($me->id))) {
            try {
                $this->resumes->applyToAlumnus($p, $this->resumes->readArchived($file, $me), false, $file['type'] === 'application/pdf' ? 'pdf' : 'docx', $me->id);
                $request->session()->forget($this->draftKey());
                $message = 'Alumni profile saved and private resume linked.';
            } catch (RuntimeException $e) {
                return redirect('/portal/alumni')->with('Error', 'Profile saved, but the resume still needs importing. '.$e->getMessage());
            }
        }

        return redirect('/portal/alumni')->with('Success', $message);
    }

    public function resume(Request $request)
    {
        $p = $this->own();
        $text = $p?->ResumeText;
        $unlinked = false;
        if (trim((string) $text) === '' && $this->files->hasResume($this->me()->id)) {
            $text = $this->resumeTextForReview($request, null);
            $unlinked = true;
        }

        return view('alumni.resume', ['text' => $text, 'draft' => $p === null, 'unlinked' => $unlinked, 'hasOriginal' => $this->files->hasResume($this->me()->id)]);
    }

    public function uploadResume(Request $request)
    {
        $me = $this->me();
        $file = $request->file('file');
        if (! ResumePipeline::validFile($file)) {
            return redirect('/portal/alumni-resume')->with('Error', 'Choose a text-based PDF or DOCX, up to 30 MB.');
        }
        try {
            $text = $this->resumes->read($file, $me);
            $p = $this->own();
            if ($p) {
                $this->resumes->applyToAlumnus($p, $text, $request->boolean('useAi'), $file->getClientOriginalExtension(), $me->id);
            }
            $this->files->saveResume($me->id, $file);
        } catch (RuntimeException $e) {
            return redirect('/portal/alumni-resume')->with('Error', $e->getMessage());
        } catch (Throwable $e) {
            Log::error('Alumni resume archive failed: '.$e->getMessage());

            return redirect('/portal/alumni-resume')->with('Error', 'Text was processed, but the original could not be saved. Check disk space and try again.');
        }
        if (! $p) {
            $request->session()->put($this->draftKey(), $text);

            return redirect('/portal/alumni-resume')->with('Success', 'Resume scanned privately. Complete your alumni eligibility details to link it to your profile.');
        }
        $request->session()->forget($this->draftKey());

        return redirect('/portal/alumni-resume')->with('Success', 'Resume text processed and original saved privately. You choose whether to share extracted text when applying.');
    }

    public function importSaved(Request $request)
    {
        $me = $this->me();
        $p = $this->own();
        $file = $this->files->getResume($me->id);
        if (! $p) {
            return redirect('/portal/alumni-resume')->with('Error', 'Complete alumni eligibility details first.');
        }
        if (! $file) {
            return redirect('/portal/alumni-resume')->with('Error', 'No saved resume was found. Upload your resume again.');
        }
        try {
            $this->resumes->applyToAlumnus($p, $this->resumes->readArchived($file, $me), false, $file['type'] === 'application/pdf' ? 'pdf' : 'docx', $me->id);
        } catch (RuntimeException $e) {
            return redirect('/portal/alumni-resume')->with('Error', $e->getMessage());
        }
        $request->session()->forget($this->draftKey());

        return redirect('/portal/alumni-resume')->with('Success', 'Saved resume imported into your alumni profile.');
    }

    public function employment(Request $request)
    {
        $p = $this->own();
        if (! $p) {
            return redirect('/portal/alumni')->with('Error', 'Complete your alumni profile first.');
        }
        $records = EmploymentHistory::query()->where('alumni_id', $p->id)->orderByDesc('is_current')->orderByDesc('start_date')->get();
        $form = $request->filled('edit') ? $records->firstWhere('id', $request->query('edit')) : new EmploymentHistory;
        abort_if($form === null, 403);

        return view('alumni.employment', ['records' => $records, 'form' => $form]);
    }

    public function saveEmployment(Request $request)
    {
        $p = $this->own();
        if (! $p) {
            return redirect('/portal/alumni')->with('Error', 'Complete your alumni profile first.');
        }
        $id = (string) $request->input('Id');
        $row = null;
        if ($id !== '' && $id !== '00000000-0000-0000-0000-000000000000') {
            $row = EmploymentHistory::query()->where('alumni_id', $p->id)->find($id);
            abort_if(! $row, 403);
        }
        $current = $request->boolean('IsCurrent');
        $today = now('Asia/Manila')->toDateString();
        $v = validator($request->all(), [
            'CompanyName' => ['required', 'string', 'max:100'],
            'Position' => ['required', 'string', 'max:100'],
            'StartDate' => ['required', 'date', 'before_or_equal:'.$today],
            'EndDate' => $current ? ['nullable'] : ['required', 'date', 'after_or_equal:StartDate'],
            'Responsibilities' => ['nullable', 'string', 'max:4000'],
        ], [
            'StartDate.*' => 'Check your start and end dates.',
            'EndDate.required' => 'A past position must have an end date.',
            'EndDate.after_or_equal' => 'End date must be on or after the start date.',
            'Responsibilities.max' => 'Keep responsibilities within 4,000 characters.',
        ]);
        if ($v->fails()) {
            return redirect('/portal/employment'.($row ? '?edit='.$row->id : '').'#experience-form')->withErrors($v)->withInput();
        }
        $row ??= new EmploymentHistory(['alumni_id' => $p->id]);
        $row->fill(['company_name' => trim($request->input('CompanyName')), 'position' => trim($request->input('Position')),
            'start_date' => $request->input('StartDate'), 'end_date' => $current ? null : $request->input('EndDate'), 'is_current' => $current,
            'responsibilities' => $request->filled('Responsibilities') ? trim($request->input('Responsibilities')) : null])->save();

        return redirect('/portal/employment')->with('Success', 'Employment record saved.');
    }

    public function removeEmployment(string $id)
    {
        $p = $this->own();
        $row = $p ? EmploymentHistory::query()->where('alumni_id', $p->id)->find($id) : null;
        abort_if(! $row, 403);
        $row->delete();

        return redirect('/portal/employment')->with('Success', 'Employment record removed.');
    }
}
