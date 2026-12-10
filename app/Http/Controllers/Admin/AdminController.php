<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\PostingStatus;
use App\Enums\SkillCategory;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Employer\EmployerController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\Resume;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/** Administrator portal: accounts, Skills Ontology, vacancy moderation. */
class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'counts' => [
                'Job seekers' => User::where('role', UserRole::JobSeeker)->count(),
                'Employers' => User::where('role', UserRole::Employer)->count(),
                'Open vacancies' => JobPosting::open()->count(),
                'Pending vacancies' => JobPosting::where('status', PostingStatus::Pending)->count(),
                'Resumes parsed' => Resume::whereNotNull('extracted_text')->count(),
                'Applications' => JobApplication::where('status', '!=', ApplicationStatus::Withdrawn)->count(),
                'Ontology skills' => Skill::count(),
            ],
            'pending' => JobPosting::where('status', PostingStatus::Pending)->with('employer', 'skills')->oldest()->get(),
        ]);
    }

    public function users(Request $request)
    {
        $users = User::query()
            ->when($request->string('q')->trim()->value(), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%$t%")->orWhere('email', 'like', "%$t%")->orWhere('company_name', 'like', "%$t%")))
            ->when(UserRole::tryFrom((string) $request->input('role')), fn ($q, $r) => $q->where('role', $r))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('admin.users', ['users' => $users, 'roles' => UserRole::cases()]);
    }

    public function toggleUser(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 409, 'You cannot deactivate your own account.');
        $user->update(['is_active' => ! $user->is_active]);
        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        return back()->with('status', $user->name.($user->is_active ? ' reactivated.' : ' deactivated.'));
    }

    public function approveJob(JobPosting $job)
    {
        $job->update(['status' => PostingStatus::Approved]);

        return back()->with('status', '"'.$job->title.'" is now published.');
    }

    public function rejectJob(JobPosting $job)
    {
        $job->update(['status' => PostingStatus::Closed]);

        return back()->with('status', '"'.$job->title.'" was not approved and is closed.');
    }

    /** Career Center: companies whose vacancies it can encode. */
    public function companies(Request $request)
    {
        return view('admin.companies', [
            'companies' => User::where('role', UserRole::Employer)->with('companyProfile')->withCount('jobPostings')
                ->when($request->string('q')->trim()->value(), fn ($q, $t) => $q->where('company_name', 'like', "%$t%"))
                ->orderBy('company_name')->paginate(25)->withQueryString(),
            'industries' => config('industries'),
        ]);
    }

    /** Adds a company record encoded by the Career Center (the employer does not need to use the system). */
    public function storeCompany(Request $request)
    {
        EmployerController::normalizeContactNumber($request);
        $data = $request->validate([
            ...EmployerController::companyRules(),
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
        ], EmployerController::COMPANY_MESSAGES, [...EmployerController::COMPANY_LABELS, 'email' => 'company email']);

        $company = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['contact_person'],
                'email' => Str::lower($data['email']),
                'password' => Str::password(32), // no one signs in with this; the employer may be onboarded later
                'role' => UserRole::Employer,
                'company_name' => $data['company_name'],
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->companyProfile()->create([...collect($data)->except(['company_name', 'email'])->all(), 'managed_by_career_center' => true]);

            return $user;
        });

        return redirect()->route('employer.jobs.create', ['company' => $company->id])
            ->with('status', $company->company_name.' added. You can now encode its vacancy.');
    }

    public function vacancies(Request $request)
    {
        return view('admin.vacancies', [
            'jobs' => JobPosting::with(['employer', 'poster'])->withCount('applications')
                ->when(PostingStatus::tryFrom((string) $request->input('status')), fn ($q, $st) => $q->where('status', $st))
                ->latest()->paginate(25)->withQueryString(),
            'statuses' => PostingStatus::cases(),
        ]);
    }

    public function skills(Request $request)
    {
        $skills = Skill::query()
            ->when($request->string('q')->trim()->value(), fn ($q, $t) => $q->where('canonical_name', 'like', "%$t%"))
            ->orderBy('category')->orderBy('canonical_name')->paginate(50)->withQueryString();

        return view('admin.skills', ['skills' => $skills, 'categories' => SkillCategory::cases(), 'edit' => $request->integer('edit') ? Skill::find($request->integer('edit')) : null]);
    }

    public function saveSkill(Request $request, ?Skill $skill = null)
    {
        $data = $request->validate([
            'canonical_name' => ['required', 'string', 'max:100', Rule::unique('skills_ontology', 'canonical_name')->ignore($skill?->id)],
            'category' => ['required', new Enum(SkillCategory::class)],
            'aliases' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['aliases'] = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) ($data['aliases'] ?? ''))))));

        $skill ? $skill->update($data) : Skill::create($data);

        return redirect()->route('admin.skills')->with('status', 'Skills Ontology saved. Re-upload or re-process resumes to apply new aliases.');
    }

    public function deleteSkill(Skill $skill)
    {
        $skill->delete();

        return back()->with('status', 'Skill removed from the ontology.');
    }
}
