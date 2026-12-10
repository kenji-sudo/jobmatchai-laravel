<?php

namespace App\Http\Controllers;

use App\Enums\EmploymentType;
use App\Enums\UserRole;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', [
            'jobs' => JobPosting::open()->with('employer')->latest()->take(6)->get(),
            'stats' => [
                'jobs' => JobPosting::open()->count(),
                'employers' => User::where('role', UserRole::Employer)->where('is_active', true)->count(),
                'seekers' => User::where('role', UserRole::JobSeeker)->count(),
            ],
        ]);
    }

    public function jobs(Request $request)
    {
        $jobs = JobPosting::open()->with(['employer', 'skills'])
            ->when($request->string('q')->trim()->value(), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhere('location', 'like', "%{$term}%")))
            ->when(EmploymentType::tryFrom((string) $request->input('type')), fn ($q, $type) => $q->where('employment_type', $type))
            ->latest()->paginate(12)->withQueryString();

        return view('jobs.index', ['jobs' => $jobs, 'types' => EmploymentType::cases()]);
    }

    public function show(JobPosting $job)
    {
        $user = auth()->user();
        $isOwner = $user && $job->employer_id === $user->id;
        abort_unless($job->isOpen() || $isOwner || $user?->hasRole(UserRole::Admin), 404);

        $job->load(['employer', 'skills']);
        $application = $user?->profile?->applications()->where('job_posting_id', $job->id)->first();

        return view('jobs.show', compact('job', 'application'));
    }

    public function dashboard(Request $request)
    {
        return match ($request->user()->role) {
            UserRole::JobSeeker => redirect()->route('seeker.dashboard'),
            UserRole::Employer => redirect()->route('employer.dashboard'),
            UserRole::Admin => redirect()->route('admin.dashboard'),
        };
    }

    public function privacy()
    {
        return view('privacy');
    }
}
