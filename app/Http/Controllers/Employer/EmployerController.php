<?php

namespace App\Http\Controllers\Employer;

use App\Enums\ApplicationStatus;
use App\Enums\EmploymentType;
use App\Enums\PostingStatus;
use App\Enums\SkillCategory;
use App\Enums\UserRole;
use App\Models\User;
use App\Rules\CompanyName;
use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\Skill;
use App\Services\AI\MatchingEngine;
use App\Services\AI\SkillExtractor;
use App\Services\Resume\ResumeProcessor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/** Employer portal: postings (Process 3.0) and privacy-masked shortlists (4.0/5.0). */
class EmployerController extends Controller
{
    public function dashboard(Request $request)
    {
        $jobs = $request->user()->jobPostings()->withCount([
            'applications as active_applications_count' => fn ($q) => $q->where('status', '!=', ApplicationStatus::Withdrawn),
        ])->latest()->get();

        return view('employer.dashboard', compact('jobs'));
    }

    public function company(Request $request)
    {
        return view('employer.company', [
            'user' => $request->user(),
            'company' => $request->user()->companyProfile,
            'industries' => config('industries'),
        ]);
    }

    public function saveCompany(Request $request)
    {
        self::normalizeContactNumber($request);
        $data = $request->validate(self::companyRules(), self::COMPANY_MESSAGES, self::COMPANY_LABELS);
        $user = $request->user();
        $first = ! $user->companyProfile;
        DB::transaction(function () use ($user, $data) {
            $user->update(['company_name' => $data['company_name']]);
            $user->companyProfile()->updateOrCreate([], collect($data)->except('company_name')->all());
        });
        $user->load('companyProfile');

        return $first
            ? redirect()->route('employer.dashboard')->with('status', 'Company profile complete. You can now post vacancies.')
            : back()->with('status', 'Company profile saved.');
    }

    public const COMPANY_LABELS = ['company_name' => 'company name', 'contact_person' => 'contact person', 'contact_number' => 'contact number'];

    public const COMPANY_MESSAGES = ['contact_number.regex' => 'Enter a valid Philippine mobile (09XXXXXXXXX) or landline number.'];

    public static function normalizeContactNumber(Request $request): void
    {
        $request->merge(['contact_number' => preg_replace('/[\s().-]/', '', (string) $request->input('contact_number'))]);
    }

    public static function companyRules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:150', new CompanyName],
            'industry' => ['required', Rule::in(config('industries'))],
            'description' => ['required', 'string', 'min:20', 'max:3000'],
            'address' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'contact_person' => ['required', 'string', 'max:120', new \App\Rules\PersonName],
            'contact_number' => ['required', 'string', 'regex:/^(\+?63|0)9\d{9}$|^(\+?63|0)\d{1,2}\d{7,8}$/'],
        ];
    }

    public function create(Request $request)
    {
        $job = new JobPosting(['employment_type' => EmploymentType::FullTime]);
        $job->employer_id = $request->integer('company') ?: null;

        return view('employer.form', $this->formData($job));
    }

    public function store(Request $request, ResumeProcessor $processor)
    {
        $byCareerCenter = $request->user()->role === UserRole::Admin;
        $job = DB::transaction(function () use ($request, $byCareerCenter) {
            [$data, $skills] = $this->validated($request);
            $employer = $byCareerCenter
                ? User::where('role', UserRole::Employer)->findOrFail($request->integer('employer_id'))
                : $request->user();
            $job = $employer->jobPostings()->create([
                ...$data,
                'posted_by' => $byCareerCenter ? $request->user()->id : null,
                // Vacancies encoded by the Career Center are published directly; employer posts are reviewed.
                'status' => $byCareerCenter ? PostingStatus::Approved : PostingStatus::Pending,
            ]);
            $job->skills()->sync($skills);

            return $job;
        });
        $processor->embedJob($job);

        return $byCareerCenter
            ? redirect()->route('admin.vacancies')->with('status', '"'.$job->title.'" was posted for '.$job->employer->company_name.' and is now published.')
            : redirect()->route('employer.dashboard')->with('status', 'Vacancy submitted. The Career Center will review it before it is published.');
    }

    public function edit(Request $request, JobPosting $job)
    {
        $this->authorizeOwner($request, $job);

        return view('employer.form', $this->formData($job->load('skills')));
    }

    public function update(Request $request, JobPosting $job, ResumeProcessor $processor)
    {
        $this->authorizeOwner($request, $job);
        DB::transaction(function () use ($request, $job) {
            [$data, $skills] = $this->validated($request);
            // Employer edits must be re-approved; Career Center edits keep their status.
            $status = $request->user()->role === UserRole::Admin || $job->status === PostingStatus::Closed ? $job->status : PostingStatus::Pending;
            $job->update([...$data, 'status' => $status]);
            $job->skills()->sync($skills);
        });
        $processor->embedJob($job->refresh());

        return $request->user()->role === UserRole::Admin
            ? redirect()->route('admin.vacancies')->with('status', 'Vacancy updated.')
            : redirect()->route('employer.dashboard')->with('status', 'Vacancy updated and sent for re-approval.');
    }

    public function toggle(Request $request, JobPosting $job)
    {
        $this->authorizeOwner($request, $job);
        $reopenAs = $request->user()->role === UserRole::Admin ? PostingStatus::Approved : PostingStatus::Pending;
        $job->update(['status' => $job->status === PostingStatus::Closed ? $reopenAs : PostingStatus::Closed]);

        return back()->with('status', $job->status === PostingStatus::Closed ? 'Vacancy closed.' : 'Vacancy reopened and sent for approval.');
    }

    /** Suggests ontology skills found in the description (Semantic Kernel role in the thesis). */
    public function suggestSkills(Request $request, SkillExtractor $extractor)
    {
        $text = (string) $request->input('text', '');

        return response()->json(collect($extractor->extract(mb_substr($text, 0, 20000)))
            ->map(fn ($f) => ['id' => $f['skill']->id, 'name' => $f['skill']->canonical_name])->values());
    }

    public function applicants(Request $request, JobPosting $job, MatchingEngine $engine)
    {
        $this->authorizeOwner($request, $job);
        $job->load('skills');

        $applications = $job->applications()->where('status', '!=', ApplicationStatus::Withdrawn)
            ->with(['resume.skills', 'resume.profile', 'profile'])->get()
            ->map(function (JobApplication $a) use ($engine, $job) {
                $a->setRelation('match', $engine->score($a->resume, $job));

                return $a;
            })
            ->sortByDesc(fn ($a) => $a->match->rf_match_score)->values();

        return view('employer.applicants', compact('job', 'applications'));
    }

    public function applicant(Request $request, JobApplication $application, MatchingEngine $engine)
    {
        $job = $application->jobPosting;
        $this->authorizeOwner($request, $job);
        $application->load(['resume.skills', 'profile.portfolioItems', 'profile.user']);

        return view('employer.applicant', [
            'application' => $application,
            'job' => $job,
            'detail' => $engine->evaluate($application->resume->load('profile'), $job->load('skills')),
        ]);
    }

    public function shortlist(Request $request, JobApplication $application)
    {
        $this->authorizeOwner($request, $application->jobPosting);
        abort_if($application->status !== ApplicationStatus::Submitted, 409, 'Only submitted applications can be shortlisted.');
        $application->update(['status' => ApplicationStatus::Shortlisted]);

        return back()->with('status', 'Candidate shortlisted.');
    }

    /** Interview + PII unmasking request; the candidate must approve before details are shown. */
    public function requestInterview(Request $request, JobApplication $application)
    {
        $this->authorizeOwner($request, $application->jobPosting);
        abort_unless(in_array($application->status, [ApplicationStatus::Submitted, ApplicationStatus::Shortlisted], true), 409);
        $application->update(['status' => ApplicationStatus::InterviewRequested, 'unmask_requested_at' => now()]);

        return back()->with('status', 'Interview requested. Contact details appear once the candidate approves.');
    }

    public function downloadResume(Request $request, JobApplication $application)
    {
        $this->authorizeOwner($request, $application->jobPosting);
        abort_unless($application->is_identity_unmasked, 403, 'The original resume is available after the candidate approves unmasking.');

        return Storage::disk(config('jobmatch.resume.disk'))->download($application->resume->storage_path, $application->resume->original_filename);
    }

    private function validated(Request $request): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'min:30', 'max:10000'],
            'employment_type' => ['required', new Enum(EmploymentType::class)],
            'location' => ['required', 'string', 'max:150'],
            'deadline' => ['required', 'date', 'after_or_equal:today'],
            'min_experience_years' => ['nullable', 'numeric', 'between:0,30'],
            'salary_benefits' => ['nullable', 'string', 'max:255'],
            'target_programs' => ['nullable', 'array'],
            'target_programs.*' => ['string', Rule::in(config('programs'))],
            'skills' => ['nullable', 'array'],
            'skills.*.id' => ['required', 'integer', 'exists:skills_ontology,id'],
            'skills.*.required' => ['nullable', 'boolean'],
            'skills.*.weight' => ['nullable', 'integer', 'between:1,5'],
        ];
        if ($request->user()->role === UserRole::Admin) {
            $rules['employer_id'] = ['required', Rule::exists('users', 'id')->where('role', UserRole::Employer->value)];
        }

        $validator = validator($request->all(), $rules, [
            'deadline.after_or_equal' => 'The application deadline cannot be in the past.',
            'employer_id.required' => 'Choose the company this vacancy belongs to.',
        ], ['employer_id' => 'company', 'min_experience_years' => 'minimum experience', 'employment_type' => 'employment type']);

        // Panel revision: a vacancy must list at least one REQUIRED skill.
        $validator->after(function ($v) use ($request) {
            $required = collect($request->input('skills', []))
                ->filter(fn ($s) => ! empty($s['selected']) && ! empty($s['required']));
            if ($required->isEmpty()) {
                $v->errors()->add('skills', 'Select at least one required skill (tick a skill and set it to "Required").');
            }
        });
        $data = $validator->validate();
        $data['min_experience_years'] ??= 0;
        $data['target_programs'] = array_values($data['target_programs'] ?? []);

        $skills = collect($request->input('skills', []))
            ->filter(fn ($s) => ! empty($s['selected']))
            ->mapWithKeys(fn ($s) => [(int) $s['id'] => [
                'is_required' => (bool) ($s['required'] ?? false),
                'priority_weight' => (int) ($s['weight'] ?? 3),
            ]])->all();
        unset($data['skills'], $data['employer_id']);

        return [$data, $skills];
    }

    private function formData(JobPosting $job): array
    {
        return [
            'job' => $job,
            'types' => EmploymentType::cases(),
            'programs' => config('programs'),
            'skillsByCategory' => Skill::orderBy('canonical_name')->get()->groupBy(fn ($s) => $s->category->value),
            'categories' => SkillCategory::cases(),
            'selected' => $job->exists ? $job->skills->keyBy('id') : collect(),
            'companies' => auth()->user()->role === UserRole::Admin
                ? User::where('role', UserRole::Employer)->where('is_active', true)->orderBy('company_name')->get(['id', 'company_name'])
                : collect(),
        ];
    }

    /** The owning employer, or the Career Center (admin), may manage a vacancy. */
    private function authorizeOwner(Request $request, JobPosting $job): void
    {
        abort_unless($job->employer_id === $request->user()->id || $request->user()->role === UserRole::Admin, 404);
    }
}
