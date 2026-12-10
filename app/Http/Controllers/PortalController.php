<?php

namespace App\Http\Controllers;

use App\Models\Alumnus;
use App\Models\Certification;
use App\Models\EmploymentHistory;
use App\Models\Employer;
use App\Models\JobPosting;
use App\Models\PlacementRecord;
use App\Models\Skill;
use App\Models\Student;
use App\Models\StudentSkill;
use App\Models\User;
use App\Services\Academic\AcademicRecords;
use App\Services\Matching\MatchingEngine;
use App\Services\PrivateFiles;
use App\Services\Profiles\StudentProfiles;
use App\Services\Resume\ResumePipeline;
use App\Services\Resume\ResumeReview;
use App\Services\Workflow\Workflow;
use App\Services\Workflow\WorkflowException;
use App\Support\AcademicPrograms;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/** Port of the C# web PortalController (workspace, profile, resume, skills, matches, placements). */
class PortalController extends Controller
{
    public function __construct(private Workflow $workflow, private PrivateFiles $files, private ResumePipeline $resumes) {}

    private function draftKey(User $u): string
    {
        return 'resume-draft:'.str_replace('-', '', $u->id);
    }

    /** WorkspaceModel equivalent for students. */
    private function workspace(Request $request): array
    {
        $me = $this->me();
        $m = ['student' => null, 'draft' => null, 'student_skills' => collect(), 'certifications' => collect(), 'error' => null];
        if (! $me->hasRole(User::STUDENT)) {
            return $m;
        }
        $m['student'] = Student::query()->where('user_id', $me->id)->first();
        $m['draft'] = $request->session()->get($this->draftKey($me));
        if ($m['student']) {
            $m['student_skills'] = StudentSkill::query()->with('skill')->where('student_id', $m['student']->id)->get()->sortBy(fn ($s) => mb_strtolower($s->skill->name ?? ''))->values();
            $m['certifications'] = Certification::query()->where('student_id', $m['student']->id)->orderByDesc('date_issued')->get();
        }

        return $m;
    }

    public function dashboard(Request $request, MatchingEngine $engine)
    {
        $me = $this->me();
        if ($me->isStaff()) {
            return redirect('/staff');
        }
        $m = $this->workspace($request) + ['applications' => collect(), 'conversations' => collect(), 'company' => null, 'jobs' => collect(),
            'employer_status' => null, 'alumni' => null, 'has_alumni_resume' => false, 'employment_records' => 0, 'ranked' => collect()];
        $m['applications'] = $this->workflow->applications($me)->reject(fn ($a) => str_starts_with($a->cover_note, 'DEMO'))->values();
        $m['conversations'] = $this->workflow->inbox($me);
        if ($me->hasRole(User::EMPLOYER) && ($m['company'] = Employer::query()->where('user_id', $me->id)->first())) {
            $m['jobs'] = JobPosting::query()->where('employer_id', $m['company']->id)->get();
            $m['employer_status'] = $this->workflow->employerStatus($me);
        }
        if ($me->hasRole(User::ALUMNI) && ($m['alumni'] = Alumnus::query()->where('user_id', $me->id)->first())) {
            $m['has_alumni_resume'] = trim((string) $m['alumni']->ResumeText) !== '';
            $m['employment_records'] = EmploymentHistory::query()->where('alumni_id', $m['alumni']->id)->count();
        }
        if ($m['student'] || $m['alumni']) {
            try {
                $m['ranked'] = ($engine->rankForUser($me->id) ?? collect())->filter(fn ($r) => $r['match']['has_criteria'])->take(3)->values();
            } catch (Throwable $e) {
                Log::warning('Top matches unavailable: '.$e->getMessage());
            }
        }
        $m['steps'] = $this->nextSteps($me, $m);
        $m['strength'] = count($m['steps']) === 0 ? 0 : (int) round(100 * count(array_filter($m['steps'], fn ($s) => $s['done'])) / count($m['steps']));

        return view('portal.dashboard', $m);
    }

    /** A short ordered checklist per role, like a profile-strength meter. */
    private function nextSteps(User $me, array $m): array
    {
        $step = fn ($title, $detail, $done, $href = null, $action = null) => compact('title', 'detail', 'done', 'href', 'action');
        $applied = $m['applications']->isNotEmpty();
        if ($me->hasRole(User::STUDENT)) {
            $s = $m['student'];
            $steps = [
                $step('Choose your career program', 'Your program helps match relevant vacancies; it is not official school verification.', trim((string) $s?->program) !== '', '/portal/profile/edit', 'Add details'),
                $step('Upload your resume', 'Skills in your resume are added to your profile for review.', trim((string) $s?->resume_text) !== '', '/portal/resume', 'Upload'),
                $step('Record at least 3 skills', $m['student_skills']->count().' recorded so far.', $m['student_skills']->count() >= 3, '/portal/skills', 'Add skills'),
            ];
            $text = trim((string) $s?->resume_text) === '' ? $m['draft'] : $s->resume_text;
            $saved = $m['certifications']->map(fn ($c) => mb_strtolower(trim($c->name)))->all();
            $pending = collect(ResumeReview::certificationCandidates($text))->contains(fn ($l) => ! in_array(mb_strtolower(trim($l)), $saved, true));
            if ($pending || $m['certifications']->isNotEmpty()) {
                $steps[] = $step('Review certifications', 'Review credentials detected in your resume or already saved on your profile.', ! $pending && $m['certifications']->isNotEmpty(), '/portal/skills#certifications', 'Review');
            }
            $steps[] = $step('Apply to a vacancy', 'Compare your match first, then introduce yourself to the employer.', $applied, '/portal/recommendations', 'See matches');

            return $steps;
        }
        if ($me->hasRole(User::ALUMNI)) {
            return [
                $step('Complete your alumni profile', 'Program and graduation year are used for matching.', $m['alumni'] !== null, '/portal/alumni', 'Add details'),
                $step('Upload your resume', 'Skills and certificates in your resume count toward matches.', $m['has_alumni_resume'], '/portal/alumni-resume', 'Upload'),
                $step('Add your employment history', 'Dated work records count as experience.', $m['employment_records'] > 0, '/portal/employment', 'Add'),
                $step('Apply to a vacancy', 'Compare your match first, then introduce yourself to the employer.', $applied, '/portal/recommendations', 'See matches'),
            ];
        }
        if ($me->hasRole(User::EMPLOYER)) {
            $verified = (bool) ($m['employer_status']['verified'] ?? false);

            return [
                $step('Create your company profile', 'Candidates and the Placement Office review it.', $m['company'] !== null, '/portal/company', 'Set up'),
                $step('Get verified by the Placement Office', $verified ? 'Your company is verified.' : 'The Placement Office confirms your company through an official contact.', $verified),
                $step('Post a vacancy with matching criteria', 'Required skills, programs and certifications let candidates see how they match.', $m['jobs']->isNotEmpty(), '/portal/manage-jobs#create', 'Post'),
                $step('Get a vacancy published', 'The Placement Office approves each vacancy before candidates can see it.', ! empty($m['employer_status']['approved_job_ids'] ?? [])),
            ];
        }

        return [];
    }

    public function profile(Request $request)
    {
        $me = $this->me();
        if ($me->hasRole(User::EMPLOYER)) {
            return redirect('/portal/company');
        }
        if (! $me->isCandidate()) {
            return view('portal.account-info');
        }
        $profile = $this->workflow->candidateProfile($me, $me->id);
        $text = $me->hasRole(User::STUDENT) ? Student::query()->where('user_id', $me->id)->value('resume_text') : Alumnus::query()->where('user_id', $me->id)->value('ResumeText');

        return view('portal.profile-view', ['profile' => $profile, 'own' => true, 'portfolio' => app(\App\Services\Profiles\Portfolio::class)->own($me),
            'resumeText' => $text ?? $request->session()->get($this->draftKey($me))]);
    }

    public function candidate(string $userId)
    {
        try {
            $profile = $this->workflow->candidateProfile($this->me(), $userId);
        } catch (WorkflowException $e) {
            return redirect('/portal/applications')->with('Error', $e->getMessage());
        }
        abort_if($profile === null, 404);

        return view('portal.profile-view', ['profile' => $profile, 'own' => false, 'resumeText' => null,
            'portfolio' => app(\App\Services\Profiles\Portfolio::class)->forViewer($this->me(), $userId) ?? collect()]);
    }

    public function editProfile(AcademicRecords $academic)
    {
        $me = $this->me();
        $student = Student::query()->where('user_id', $me->id)->first();

        return view('portal.profile-edit', ['student' => $student, 'academicStatus' => $student ? $academic->status($me->id) : null]);
    }

    public function saveCareerProgram(Request $request, StudentProfiles $profiles)
    {
        $program = AcademicPrograms::canonical($request->input('Program', $request->input('program')));
        if (trim((string) $request->input('Program', $request->input('program'))) !== '' && ! array_key_exists($program, AcademicPrograms::ALL)) {
            return redirect('/portal/profile/edit')->with('Error', 'Choose a listed program or Other.');
        }
        $profiles->ensure($this->me(), $program);

        return redirect('/portal/profile/edit')->with('Success', 'Career program saved. School verification is separate.');
    }

    public function resume(Request $request)
    {
        $me = $this->me();
        $m = $this->workspace($request);
        if (trim((string) $m['student']?->resume_text) === '' && trim((string) $m['draft']) === '' && ($file = $this->files->getResume($me->id))) {
            try {
                $m['draft'] = $this->resumes->readArchived($file, $me);
                $request->session()->put($this->draftKey($me), $m['draft']);
            } catch (RuntimeException $e) {
                $m['error'] = $e->getMessage();
            }
        }

        return view('portal.resume', $m + ['hasOriginal' => $this->files->hasResume($me->id)]);
    }

    public function uploadResume(Request $request, StudentProfiles $profiles)
    {
        $me = $this->me();
        $file = $request->file('file');
        if (! ResumePipeline::validFile($file)) {
            return back()->withErrors(['file' => 'Choose a text-based PDF or DOCX, up to 30 MB.']);
        }
        try {
            $text = $this->resumes->read($file, $me);
            $student = $profiles->ensure($me, null);
            $this->resumes->applyToStudent($student, $text, $request->boolean('useAi'), $request->boolean('shareNewSkills'));
        } catch (RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }
        try {
            $this->files->saveResume($me->id, $file);
        } catch (Throwable $e) {
            Log::error('Resume archive failed: '.$e->getMessage());

            return back()->withErrors(['file' => 'Text was processed, but the private original could not be saved. Check disk space before uploading again.']);
        }
        $request->session()->forget($this->draftKey($me));

        return redirect('/portal/resume')->with('Success', 'Resume saved. Review detected background and skills; existing profile values are preserved. Optional AI analysis falls back to local scanning if unavailable.');
    }

    public function importSavedResume(Request $request)
    {
        $me = $this->me();
        $student = Student::query()->where('user_id', $me->id)->first();
        $file = $this->files->getResume($me->id);
        if (! $student) {
            return redirect('/portal/resume')->with('Error', 'Create your career profile before linking your private resume.');
        }
        if (! $file) {
            return redirect('/portal/resume')->with('Error', 'No saved resume was found. Upload your resume again.');
        }
        try {
            $this->resumes->applyToStudent($student, $this->resumes->readArchived($file, $me), false, false);
        } catch (RuntimeException $e) {
            return redirect('/portal/resume')->with('Error', $e->getMessage());
        }
        $request->session()->forget($this->draftKey($me));

        return redirect('/portal/resume')->with('Success', 'Saved resume imported and recognized skills linked to your profile.');
    }

    public function downloadResume()
    {
        $me = $this->me();
        $file = $this->files->getResume($me->id);
        if (! $file) {
            return redirect($me->hasRole(User::ALUMNI) ? '/portal/alumni-resume' : '/portal/resume')
                ->with('Error', 'No original document has been archived yet. Upload your resume again to enable downloading.');
        }

        return response($file['bytes'], 200, ['Content-Type' => $file['type'], 'Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'attachment; filename="'.addcslashes($file['name'], '"\\').'"']);
    }

    public function previewResume()
    {
        $file = $this->files->getResume($this->me()->id);
        abort_if(! $file || $file['type'] !== 'application/pdf', 404);

        return response($file['bytes'], 200, ['Content-Type' => 'application/pdf', 'Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline', 'X-Frame-Options' => 'SAMEORIGIN']);
    }

    public function skills(Request $request)
    {
        return view('portal.skills', $this->workspace($request) + ['skills' => Skill::query()->orderBy('name')->get()]);
    }

    public function addSkill(Request $request)
    {
        $skillId = (string) $request->input('skillId');
        $level = filter_var($request->input('proficiencyLevel'), FILTER_VALIDATE_INT);
        $years = $request->filled('yearsOfExperience') ? filter_var($request->input('yearsOfExperience'), FILTER_VALIDATE_INT) : null;
        if (! Skill::query()->whereKey($skillId)->exists() || $level === false || $level < 1 || $level > 5 || $years === false || ($years !== null && ($years < 0 || $years > 50))) {
            return redirect('/portal/skills')->with('Error', 'Choose a skill, proficiency from 1 to 5, and experience from 0 to 50 years.');
        }
        $student = Student::query()->where('user_id', $this->me()->id)->first();
        if (! $student) {
            return redirect('/portal/skills')->with('Error', 'Choose your career program or upload your resume first.');
        }
        if (StudentSkill::query()->where('student_id', $student->id)->where('skill_id', $skillId)->exists()) {
            return redirect('/portal/skills')->with('Error', 'Skill is already attached to this student.');
        }
        StudentSkill::create(['student_id' => $student->id, 'skill_id' => $skillId, 'proficiency_level' => $level, 'years_of_experience' => $years]);

        return redirect('/portal/skills')->with('Success', 'Skill added.');
    }

    public function addCertification(Request $request)
    {
        $back = redirect('/portal/skills?addCertification=true#certifications');
        $v = validator($request->all(), [
            'Name' => ['required', 'string', 'max:100'],
            'IssuingAuthority' => ['required', 'string', 'max:100'],
            'DateIssued' => ['required', 'date', 'before_or_equal:today'],
            'ExpiryDate' => ['nullable', 'date', 'after_or_equal:today', 'after:DateIssued'],
            'VerificationUrl' => ['nullable', 'url:http,https', 'max:500'],
            'CredentialId' => ['nullable', 'string', 'max:50'],
        ]);
        if ($v->fails()) {
            return $back->with('Error', 'Check the certification name, issuer, dates and verification URL.')->withInput();
        }
        $student = Student::query()->where('user_id', $this->me()->id)->first();
        if (! $student) {
            return $back->with('Error', 'Choose your career program or upload your resume first.');
        }
        Certification::create(['student_id' => $student->id, 'name' => trim($request->input('Name')), 'issuing_authority' => trim($request->input('IssuingAuthority')),
            'date_issued' => $request->date('DateIssued'), 'expiry_date' => $request->date('ExpiryDate'),
            'verification_url' => $request->filled('VerificationUrl') ? trim($request->input('VerificationUrl')) : null,
            'credential_id' => $request->filled('CredentialId') ? trim($request->input('CredentialId')) : null]);

        return redirect('/portal/skills')->with('Success', 'Certification added.');
    }

    public function editSkill(Request $request, string $id)
    {
        $student = Student::query()->where('user_id', $this->me()->id)->first();
        if (! $student) {
            return redirect('/portal/skills')->with('Error', 'Complete your student profile first.');
        }
        $entry = StudentSkill::query()->where('student_id', $student->id)->find($id);
        abort_if(! $entry, 403);
        $level = filter_var($request->input('proficiencyLevel'), FILTER_VALIDATE_INT);
        $years = $request->filled('yearsOfExperience') ? filter_var($request->input('yearsOfExperience'), FILTER_VALIDATE_INT) : null;
        if ($level === false || $level < 1 || $level > 5 || $years === false || ($years !== null && ($years < 0 || $years > 50))) {
            return redirect('/portal/skills')->with('Error', 'Use proficiency 1–5 and experience 0–50 years.');
        }
        $entry->update(['proficiency_level' => $level, 'years_of_experience' => $years]);

        return redirect('/portal/skills')->with('Success', 'Skill updated.');
    }

    public function removeSkill(string $id)
    {
        return $this->removeStudentRecord(StudentSkill::class, $id);
    }

    public function removeCertification(string $id)
    {
        return $this->removeStudentRecord(Certification::class, $id);
    }

    private function removeStudentRecord(string $model, string $id)
    {
        $student = Student::query()->where('user_id', $this->me()->id)->first();
        if (! $student) {
            return redirect('/portal/skills')->with('Error', 'Complete your student profile first.');
        }
        $row = $model::query()->where('student_id', $student->id)->find($id);
        abort_if(! $row, 403);
        $row->delete();

        return redirect('/portal/skills')->with('Success', 'Record removed.');
    }

    public function recommendations(Request $request, MatchingEngine $engine)
    {
        $me = $this->me();
        $m = ($me->hasRole(User::ALUMNI) ? ['student' => null, 'student_skills' => collect(), 'certifications' => collect(), 'draft' => null, 'error' => null] : $this->workspace($request))
            + ['alumni' => null, 'ranked' => collect(), 'match_type' => null, 'course_only' => false, 'selected' => null];
        if ($me->hasRole(User::ALUMNI)) {
            $m['alumni'] = Alumnus::query()->where('user_id', $me->id)->first();
        }
        if ($m['student'] || $m['alumni']) {
            $type = (string) $request->query('type');
            $m['match_type'] = array_key_exists($type, JobPosting::TYPES) ? $type : null;
            $m['course_only'] = $request->has('courseOnly') ? $request->boolean('courseOnly') : trim((string) ($m['student']?->program ?? $m['alumni']?->program)) !== '';
            $m['ranked'] = ($engine->rankForUser($me->id) ?? collect())
                ->filter(fn ($r) => trim((string) $r['job']->title) !== '')
                ->filter(fn ($r) => ($m['match_type'] === null || $r['job']->employment_type === $m['match_type'])
                    && (! $m['course_only'] || collect($r['match']['components'])->contains(fn ($c) => $c['name'] === 'Program' && $c['specified'] && $c['value'] > 0)))
                ->values();
            $jobId = $request->query('jobId');
            $m['selected'] = $jobId ? $m['ranked']->first(fn ($r) => $r['job']->id === $jobId) : $m['ranked']->first(fn ($r) => $r['match']['has_criteria']);
            if ($jobId && ! $m['selected']) {
                $m['error'] = 'That vacancy is not available in these results. Choose another or clear the filters.';
            }
        }

        return view('portal.recommendations', $m);
    }

    public function placements(Request $request)
    {
        $me = $this->me();
        if (! $me->hasRole(User::STUDENT)) {
            return view('portal.hired-placements', ['rows' => $this->workflow->applications($me)->where('status', 'Hired')->values()]);
        }
        $m = $this->workspace($request);
        $m['error'] = null; $m['placements'] = $m['student'] ? PlacementRecord::query()->with('job.employer')->where('student_id', $m['student']->id)->orderByDesc('placement_date')->get() : collect();

        return view('portal.placements', $m);
    }
}
