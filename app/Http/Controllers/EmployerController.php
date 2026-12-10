<?php

namespace App\Http\Controllers;

use App\Models\Employer;
use App\Models\EmployerVerification;
use App\Models\JobApproval;
use App\Models\JobPosting;
use App\Models\JobSkill;
use App\Models\RecruitmentApplication;
use App\Models\Skill;
use App\Models\WorkflowAudit;
use App\Services\Career\VacancyCriteria;
use App\Services\Career\VacancyForm;
use App\Support\Industries;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/** Company profile and vacancy management (port of the C# EmployerController and RoleTools EditJob). */
class EmployerController extends Controller
{
    private const DRAFT = 'job-draft';

    private function ownCompany(): ?Employer
    {
        return Employer::query()->with('verification')->where('user_id', $this->me()->id)->first();
    }

    public function company(Request $request)
    {
        $company = $this->ownCompany();
        $form = $request->old() ? [
            'CompanyName' => old('CompanyName'), 'Industry' => old('Industry'), 'Website' => old('Website'), 'CompanyDescription' => old('CompanyDescription'),
        ] : [
            'CompanyName' => $company?->company_name, 'Industry' => $company?->industry, 'Website' => $company?->website, 'CompanyDescription' => $company?->company_description,
        ];

        return view('employer.company', ['company' => $company, 'form' => $form, 'verified' => $company?->isVerified() === true]);
    }

    public function saveCompany(Request $request)
    {
        $company = $this->ownCompany();
        $data = Validator::make($request->all(), [
            'CompanyName' => ['required', 'string', 'max:80', new \App\Rules\CompanyName],
            'Industry' => ['required', 'string', 'max:80', function ($attr, $value, $fail) {
                if (! in_array(mb_strtolower(trim((string) $value)), array_map('mb_strtolower', Industries::ALL), true)) {
                    $fail('Choose an industry from the list.');
                }
            }],
            'Website' => ['nullable', 'string', 'max:500', function ($attr, $value, $fail) {
                $parts = parse_url(trim((string) $value));
                if (! $parts || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host'])) {
                    $fail('Use an HTTP or HTTPS website address.');
                }
            }],
            'CompanyDescription' => ['nullable', 'string', 'max:1000'],
        ], [
            'CompanyName.required' => 'Company name is required.', 'CompanyName.max' => 'Company name cannot exceed 80 characters.',
            'Industry.required' => 'Choose your industry.', 'Website.max' => 'Website cannot exceed 500 characters.',
            'CompanyDescription.max' => 'Company description cannot exceed 1000 characters.',
        ])->validate();

        $name = trim($data['CompanyName']);
        $taken = Employer::query()->whereRaw('lower(company_name) = ?', [mb_strtolower($name)])
            ->when($company, fn ($q) => $q->whereKeyNot($company->id))->exists();
        if ($taken) {
            return back()->withInput()->withErrors(['CompanyName' => "Employer with company name '{$name}' already exists."]);
        }
        $industry = collect(Industries::ALL)->first(fn ($i) => mb_strtolower($i) === mb_strtolower(trim($data['Industry'])));
        $values = [
            'company_name' => $name, 'industry' => $industry,
            'website' => trim((string) ($data['Website'] ?? '')) ?: null,
            'company_description' => trim((string) ($data['CompanyDescription'] ?? '')) ?: null,
        ];
        $me = $this->me();
        DB::transaction(function () use ($company, $values, $me) {
            if (! $company) {
                Employer::create($values + ['user_id' => $me->id]);

                return;
            }
            $company->update($values);
            // As in C#: a changed company profile needs a new staff verification.
            EmployerVerification::query()->whereKey($company->id)->update(['Verified' => false]);
            WorkflowAudit::record($me->id, 'Company updated; verification required', (string) $company->id);
        });

        return redirect('/portal/company')->with('Success', 'Company profile saved. Staff verification is required after changes.');
    }

    public function jobs(Request $request)
    {
        $company = $this->ownCompany();
        if (! $company) {
            return redirect('/portal/company')->with('Error', 'Set up your company profile before adding job listings.');
        }
        $jobs = JobPosting::query()->with('approval')->where('employer_id', $company->id)->orderByDesc('posted_date')->get();
        $counts = RecruitmentApplication::query()->whereIn('JobId', $jobs->pluck('id'))
            ->selectRaw('"JobId" as job_id, count(*) as total')->groupBy('JobId')->pluck('total', 'job_id');
        $draft = (array) $request->session()->get(self::DRAFT, []);

        return view('employer.jobs', [
            'jobs' => $jobs, 'counts' => $counts, 'company' => $company, 'verified' => $company->isVerified(),
            'draft' => $draft + VacancyForm::fromJob(null),
            'criteria' => $this->criteria($draft['Requirements'] ?? '', $draft['Programs'] ?? null, $draft['OtherPrograms'] ?? null, $draft['RequiredCertifications'] ?? null),
            'selected' => (array) ($draft['RequiredSkillIds'] ?? []),
            'catalog' => Skill::query()->orderBy('category')->orderBy('name')->get(),
        ]);
    }

    public function addJob(Request $request)
    {
        $input = $request->only(['Title', 'Description', 'Requirements', 'PreferredSkills', 'MinExperienceYears', 'MinSalary', 'MaxSalary',
            'Location', 'EmploymentType', 'Deadline', 'RequiredSkillIds', 'Programs', 'OtherPrograms', 'RequiredCertifications']);
        $request->session()->put(self::DRAFT, $input);
        [$job, $skills, $errors] = VacancyForm::read($input);
        if ($errors) {
            // Panel revision 7: keep each error with its field so the form can highlight it.
            return redirect('/portal/manage-jobs#create')->with('FieldErrors', $errors);
        }
        $company = $this->ownCompany();
        if (! $company) {
            return redirect('/portal/company')->with('Error', 'Complete your company profile first.');
        }
        DB::transaction(function () use ($job, $skills, $company) {
            $deadline = VacancyForm::deadline($job['deadline_input']);
            unset($job['deadline_input']);
            $created = JobPosting::create($job + [
                'employer_id' => $company->id, 'is_active' => true, 'posted_date' => now(), 'deadline' => $deadline,
                'views' => 0, 'applications' => 0,
            ]);
            VacancyForm::syncSkills($created->id, $skills);
        });
        $request->session()->forget(self::DRAFT);

        return redirect('/portal/manage-jobs')->with('Success', 'Opportunity created. Staff approval is required before publication.');
    }

    public function changeStatus(string $id, string $action)
    {
        abort_unless(in_array($action, ['close', 'reopen'], true), 400);
        $company = $this->ownCompany();
        if (! $company) {
            return redirect('/portal/company')->with('Error', 'Complete your company profile first.');
        }
        $job = JobPosting::query()->whereKey($id)->where('employer_id', $company->id)->first();
        abort_unless($job, 403);
        if ($action === 'reopen' && $job->deadline && $job->deadline->lte(now())) {
            return redirect('/portal/manage-jobs')->with('Error', 'An expired deadline must be updated before reopening. Edit the vacancy and choose a new deadline.');
        }
        $job->update(['is_active' => $action === 'reopen']);

        return redirect('/portal/manage-jobs')->with('Success', 'Listing status updated.');
    }

    private function ownJob(string $id): ?JobPosting
    {
        $company = $this->ownCompany();

        return $company ? JobPosting::query()->whereKey($id)->where('employer_id', $company->id)->first() : null;
    }

    public function editJob(string $id)
    {
        $job = $this->ownJob($id);
        abort_unless($job, 403);
        $form = session('EditInput') ?? VacancyForm::fromJob($job);
        $selected = session('EditInput') ? (session('EditInput')['RequiredSkillIds'] ?? [])
            : JobSkill::query()->where('job_posting_id', $job->id)->where('is_required', true)->pluck('skill_id')->map(fn ($s) => (string) $s)->all();

        return view('employer.edit-job', [
            'job' => $job, 'form' => $form + VacancyForm::fromJob(null), 'selected' => (array) $selected,
            'criteria' => session('EditInput')
                ? $this->criteria($form['Requirements'] ?? '', $form['Programs'] ?? null, $form['OtherPrograms'] ?? null, $form['RequiredCertifications'] ?? null)
                : VacancyCriteria::parse($job->requirements),
            'catalog' => Skill::query()->orderBy('category')->orderBy('name')->get(),
        ]);
    }

    public function updateJob(Request $request, string $id)
    {
        $job = $this->ownJob($id);
        abort_unless($job, 403);
        $input = $request->only(['Title', 'Description', 'Requirements', 'PreferredSkills', 'MinExperienceYears', 'MinSalary', 'MaxSalary',
            'Location', 'EmploymentType', 'Deadline', 'RequiredSkillIds', 'Programs', 'OtherPrograms', 'RequiredCertifications']);
        [$values, $skills, $errors] = VacancyForm::read($input);
        if ($errors) {
            return redirect("/portal/manage-jobs/{$job->id}/edit")->with('FieldErrors', $errors)->with('EditInput', $input);
        }
        $me = $this->me();
        DB::transaction(function () use ($job, $values, $skills, $me) {
            $deadline = VacancyForm::deadline($values['deadline_input']);
            unset($values['deadline_input']);
            $job->update($values + ['deadline' => $deadline]);
            VacancyForm::syncSkills($job->id, $skills);
            // As in C#: an edited listing goes back to staff review.
            JobApproval::query()->whereKey($job->id)->update(['Approved' => false, 'Note' => 'Edited listing requires a new review']);
            WorkflowAudit::record($me->id, 'Vacancy updated; review required', (string) $job->id);
        });

        return redirect('/portal/manage-jobs')->with('Success', 'Opportunity updated. Staff approval is required before publication.');
    }

    /** Rebuilds the criteria the employer entered, for redisplay after an error. */
    private function criteria(?string $notes, ?array $programs, ?string $other, ?string $certifications): VacancyCriteria
    {
        if ($programs === null && $other === null && $certifications === null) {
            return VacancyCriteria::parse($notes);
        }

        return new VacancyCriteria((string) $notes, VacancyCriteria::programsFrom($programs, $other), VacancyCriteria::splitList($certifications));
    }
}
