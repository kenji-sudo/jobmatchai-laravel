<?php

namespace App\Http\Controllers\Seeker;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Services\AI\MatchingEngine;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Thesis Process 5.0 (job-seeker side). */
class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        return view('seeker.applications', [
            'applications' => $request->user()->profile->applications()
                ->with(['jobPosting.employer', 'resume'])->latest()->get(),
        ]);
    }

    public function store(Request $request, JobPosting $job, MatchingEngine $engine)
    {
        abort_unless($job->isOpen(), 404);
        $profile = $request->user()->profile;
        $data = $request->validate([
            'resume_id' => ['required', Rule::exists('resumes', 'id')->where('job_seeker_profile_id', $profile->id)->whereNotNull('extracted_text')],
            'cover_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $existing = $profile->applications()->where('job_posting_id', $job->id)->first();
        if ($existing && $existing->status !== ApplicationStatus::Withdrawn) {
            return back()->withErrors(['resume_id' => 'You already applied to this vacancy.']);
        }

        $application = JobApplication::updateOrCreate(
            ['job_seeker_profile_id' => $profile->id, 'job_posting_id' => $job->id],
            [...$data, 'status' => ApplicationStatus::Submitted, 'is_identity_unmasked' => false,
                'unmask_requested_at' => null, 'unmask_approved_at' => null],
        );
        $engine->score($application->resume, $job->load('skills'));

        return redirect()->route('seeker.applications.index')->with('status', 'Application submitted to '.$job->employer->company_name.'.');
    }

    public function withdraw(Request $request, JobApplication $application)
    {
        $this->authorizeOwner($request, $application);
        $application->update(['status' => ApplicationStatus::Withdrawn]);

        return back()->with('status', 'Application withdrawn.');
    }

    /** The candidate explicitly approves revealing identity to the employer. */
    public function approveUnmask(Request $request, JobApplication $application)
    {
        $this->authorizeOwner($request, $application);
        abort_unless($application->isUnmaskPending(), 409, 'There is no pending unmasking request.');
        $application->update(['is_identity_unmasked' => true, 'unmask_approved_at' => now()]);

        return back()->with('status', 'Your contact details are now visible to this employer.');
    }

    public function declineUnmask(Request $request, JobApplication $application)
    {
        $this->authorizeOwner($request, $application);
        abort_unless($application->isUnmaskPending(), 409, 'There is no pending unmasking request.');
        $application->update(['unmask_requested_at' => null, 'status' => ApplicationStatus::Shortlisted]);

        return back()->with('status', 'Interview request declined. Your identity stays masked.');
    }

    private function authorizeOwner(Request $request, JobApplication $application): void
    {
        abort_unless($application->job_seeker_profile_id === $request->user()->profile?->id, 404);
    }
}
