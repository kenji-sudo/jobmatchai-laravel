<?php

namespace App\Http\Controllers;

use App\Models\Employer;
use App\Models\EmployerVerification;
use App\Models\JobApproval;
use App\Models\JobPosting;
use App\Models\Skill;
use App\Models\User;
use App\Models\WorkflowAudit;
use App\Rules\CompanyName;
use App\Rules\PersonName;
use App\Services\Auth\CSharpPasswordHasher;
use App\Services\Career\VacancyCriteria;
use App\Services\Career\VacancyForm;
use App\Support\Industries;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/** Panel revision 4: the Career Center encodes partner companies and their vacancies (port of the C# CareerCenterController). */
class CareerCenterController extends Controller
{
    private const FIELDS = ['Title', 'Description', 'Requirements', 'PreferredSkills', 'MinExperienceYears', 'MinSalary', 'MaxSalary',
        'Location', 'EmploymentType', 'Deadline', 'RequiredSkillIds', 'Programs', 'OtherPrograms', 'RequiredCertifications'];

    public function index(Request $request)
    {
        $job = (array) session('EncodeJob', []);
        $verified = EmployerVerification::query()->where('Verified', true)->pluck('EmployerId')->map(fn ($id) => (string) $id)->all();

        return view('staff.encode', [
            'companies' => Employer::query()->orderBy('company_name')->get()->map(fn ($e) => (object) [
                'id' => (string) $e->id, 'company' => $e->company_name, 'industry' => $e->industry, 'verified' => in_array((string) $e->id, $verified, true)]),
            'company' => (array) session('EncodeCompany', []),
            'job' => $job + VacancyForm::fromJob(null),
            'employerId' => (string) ($job['employerId'] ?? $request->query('employerId', '')),
            'criteria' => isset($job['Title'])
                ? new VacancyCriteria((string) ($job['Requirements'] ?? ''), VacancyCriteria::programsFrom((array) ($job['Programs'] ?? []), $job['OtherPrograms'] ?? null), VacancyCriteria::splitList($job['RequiredCertifications'] ?? null))
                : VacancyCriteria::parse(''),
            'selected' => (array) ($job['RequiredSkillIds'] ?? []),
            'catalog' => Skill::query()->orderBy('category')->orderBy('name')->get(),
            'anchor' => session('EncodeAnchor'),
        ]);
    }

    public function addCompany(Request $request, CSharpPasswordHasher $hasher)
    {
        $input = (array) $request->input('Company', []);
        $errors = Validator::make($input, [
            'CompanyName' => ['required', 'string', 'max:80', new CompanyName],
            'Industry' => ['required', 'string', function ($a, $v, $fail) {
                if (! in_array(mb_strtolower(trim((string) $v)), array_map('mb_strtolower', Industries::ALL), true)) {
                    $fail('Choose an industry.');
                }
            }],
            'Website' => ['nullable', 'string', 'max:500', function ($a, $v, $fail) {
                if (! jm_web_link(trim((string) $v))) {
                    $fail('Use an HTTP or HTTPS website address.');
                }
            }],
            'CompanyDescription' => ['nullable', 'string', 'max:1000'],
            'ContactFirstName' => ['required', 'string', 'max:50', new PersonName],
            'ContactLastName' => ['required', 'string', 'max:50', new PersonName],
            'ContactEmail' => ['required', 'string', 'email', 'max:254'],
        ], [
            'CompanyName.required' => 'Company name is required.', 'Industry.required' => 'Choose an industry.',
            'ContactFirstName.required' => 'Contact first name is required.', 'ContactLastName.required' => 'Contact last name is required.',
            'ContactEmail.required' => 'Contact email is required.', 'ContactEmail.email' => 'Enter a valid email address.',
        ], ['ContactFirstName' => 'contact first name', 'ContactLastName' => 'contact last name', 'CompanyName' => 'company name'])->errors()->toArray();
        $email = mb_strtolower(trim((string) ($input['ContactEmail'] ?? '')));
        $name = trim((string) ($input['CompanyName'] ?? ''));
        if (! $errors && User::query()->whereRaw('lower(email) = ?', [$email])->exists()) {
            $errors['ContactEmail'][] = 'An account already uses this contact email.';
        }
        if (! $errors && Employer::query()->whereRaw('lower(company_name) = ?', [mb_strtolower($name)])->exists()) {
            $errors['CompanyName'][] = 'This company is already registered.';
        }
        if ($errors) {
            $keyed = collect($errors)->mapWithKeys(fn ($m, $k) => ["Company[$k]" => $m])->all();

            return redirect('/staff/encode#company')->with(['FieldErrors' => $keyed, 'EncodeCompany' => $input, 'EncodeAnchor' => 'company']);
        }
        $me = $this->me();
        $officer = $me->hasRole(User::PLACEMENT_OFFICER);
        $employer = DB::transaction(function () use ($input, $email, $name, $hasher, $me, $officer) {
            // Unusable random password: the contact sets their own through "Forgot password".
            $user = User::create(['first_name' => trim($input['ContactFirstName']), 'last_name' => trim($input['ContactLastName']), 'email' => $email,
                'role' => User::EMPLOYER, 'password_hash' => $hasher->hash(bin2hex(random_bytes(24))), 'is_active' => true]);
            $employer = Employer::create(['user_id' => $user->id, 'company_name' => $name,
                'industry' => collect(Industries::ALL)->first(fn ($i) => mb_strtolower($i) === mb_strtolower(trim($input['Industry']))),
                'website' => trim((string) ($input['Website'] ?? '')) ?: null,
                'company_description' => trim((string) ($input['CompanyDescription'] ?? '')) ?: null]);
            // The Placement Office entered the company itself, so its identity is already reviewed.
            if ($officer) {
                EmployerVerification::create(['EmployerId' => $employer->id, 'Verified' => true, 'ReviewedBy' => $me->id, 'ReviewedAt' => now()]);
            }
            WorkflowAudit::record($me->id, 'Company encoded by Career Center', (string) $employer->id);

            return $employer;
        });

        return redirect("/staff/encode?employerId={$employer->id}#vacancy")->with('Success', $officer
            ? "{$employer->company_name} was added and verified. Encode its vacancies below. The contact can claim the account with \"Forgot password\"."
            : "{$employer->company_name} was added. A Placement Officer must verify it before its vacancies are published.");
    }

    public function addJob(Request $request)
    {
        $input = $request->only(self::FIELDS);
        $employerId = (string) $request->input('employerId', '');
        [$job, $skills, $errors] = VacancyForm::read($input);
        $employer = $employerId !== '' ? Employer::query()->find($employerId) : null;
        if (! $employer) {
            $errors['employerId'][] = $employerId === '' ? 'Choose the company this vacancy is for.' : 'Choose a registered company.';
        }
        if ($errors) {
            return redirect('/staff/encode#vacancy')->with(['FieldErrors' => $errors, 'EncodeJob' => $input + ['employerId' => $employerId], 'EncodeAnchor' => 'vacancy']);
        }
        $me = $this->me();
        $published = $me->hasRole(User::PLACEMENT_OFFICER) && $employer->isVerified();
        DB::transaction(function () use ($job, $skills, $employer, $me, $published) {
            $deadline = VacancyForm::deadline($job['deadline_input']);
            unset($job['deadline_input']);
            $created = JobPosting::create($job + ['employer_id' => $employer->id, 'is_active' => true, 'posted_date' => now(), 'deadline' => $deadline, 'views' => 0, 'applications' => 0]);
            VacancyForm::syncSkills($created->id, $skills);
            if ($published) {
                JobApproval::create(['JobId' => $created->id, 'Approved' => true, 'Note' => 'Encoded and approved by Career Center', 'ReviewedBy' => $me->id, 'ReviewedAt' => now()]);
            }
            WorkflowAudit::record($me->id, 'Vacancy encoded by Career Center', (string) $created->id);
        });

        return redirect("/staff/encode?employerId={$employer->id}#vacancy")->with('Success', $published
            ? "\"{$job['title']}\" is encoded and published to matching candidates."
            : "\"{$job['title']}\" is encoded. It is published once a Placement Officer verifies the company and approves the vacancy on the Staff workspace.");
    }
}
