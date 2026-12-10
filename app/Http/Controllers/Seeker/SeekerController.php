<?php

namespace App\Http\Controllers\Seeker;

use App\Enums\SeekerType;
use App\Http\Controllers\Controller;
use App\Models\JobPosting;
use App\Rules\PersonName;
use App\Services\AI\MatchingEngine;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;

class SeekerController extends Controller
{
    public function dashboard(Request $request, MatchingEngine $engine)
    {
        $profile = $request->user()->profile;
        $resume = $profile->primaryResume;
        $top = $resume?->extracted_text
            ? $engine->rankJobs($resume->load('skills', 'profile'), JobPosting::open()->with(['skills', 'employer'])->get())->take(3)
            : collect();

        return view('seeker.dashboard', [
            'profile' => $profile,
            'resume' => $resume,
            'top' => $top,
            'applications' => $profile->applications()->with('jobPosting.employer')->latest()->take(5)->get(),
            'pendingUnmask' => $profile->applications()->whereNotNull('unmask_requested_at')->where('is_identity_unmasked', false)->count(),
        ]);
    }

    public function editProfile(Request $request)
    {
        return view('seeker.profile', ['profile' => $request->user()->profile, 'programs' => config('programs')]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'seeker_type' => ['required', new Enum(SeekerType::class)],
            'full_name' => ['required', 'string', 'max:120', new PersonName],
            'phone_number' => ['nullable', 'string', 'max:40'],
            'home_address' => ['nullable', 'string', 'max:255'],
            'academic_program' => ['required', 'string', 'max:150'],
            'graduation_year' => ['nullable', 'integer', 'between:1990,'.(now()->year + 2)],
            'years_of_experience' => ['nullable', 'numeric', 'between:0,50'],
            'qualifications_summary' => ['nullable', 'string', 'max:3000'],
        ], [], ['full_name' => 'full name']);
        $data['years_of_experience'] ??= 0;

        $profile = $request->user()->profile;
        $identityChanged = $profile->full_name !== $data['full_name'] || $profile->home_address !== $data['home_address'];
        $profile->update($data);
        $request->user()->update(['name' => $data['full_name']]);

        // Re-mask resumes when identifiers change so no stale name/address leaks to employers.
        if ($identityChanged) {
            $profile->resumes->each(fn ($r) => \App\Jobs\ProcessResume::dispatch($r));
        }

        return back()->with('status', 'Profile saved.');
    }

    public function portfolio(Request $request)
    {
        return view('seeker.portfolio', [
            'items' => $request->user()->profile->portfolioItems,
            'types' => config('portfolio.types'),
            'edit' => $request->integer('edit') ? $request->user()->profile->portfolioItems()->find($request->integer('edit')) : null,
        ]);
    }

    public function savePortfolio(Request $request, ?\App\Models\PortfolioItem $item = null)
    {
        $profile = $request->user()->profile;
        abort_if($item && $item->job_seeker_profile_id !== $profile->id, 404);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'project_type' => ['required', \Illuminate\Validation\Rule::in(config('portfolio.types'))],
            'description' => ['required', 'string', 'max:2000'],
            'url' => ['nullable', 'url:http,https', 'max:255'],
            'year' => ['nullable', 'integer', 'between:1990,'.now()->year],
        ], [], ['project_type' => 'type', 'url' => 'link']);
        if (! $item && $profile->portfolioItems()->count() >= 20) {
            return back()->withErrors(['title' => 'You can keep up to 20 portfolio items.']);
        }
        $item ? $item->update($data) : $profile->portfolioItems()->create($data);

        return redirect()->route('seeker.portfolio')->with('status', 'Portfolio saved.');
    }

    public function deletePortfolio(Request $request, \App\Models\PortfolioItem $item)
    {
        abort_if($item->job_seeker_profile_id !== $request->user()->profile->id, 404);
        $item->delete();

        return back()->with('status', 'Portfolio item removed.');
    }

    public function recommendations(Request $request, MatchingEngine $engine)
    {
        $resume = $request->user()->profile->primaryResume;
        if (! $resume?->extracted_text) {
            return redirect()->route('seeker.resumes.index')->with('status', 'Upload a resume and mark it primary to see ranked recommendations.');
        }

        $ranked = $engine->rankJobs($resume->load('skills', 'profile'), JobPosting::open()->with(['skills', 'employer'])->get());

        return view('seeker.recommendations', compact('ranked', 'resume'));
    }

    public function match(Request $request, JobPosting $job, MatchingEngine $engine)
    {
        abort_unless($job->isOpen(), 404);
        $resume = $request->user()->profile->primaryResume;
        if (! $resume?->extracted_text) {
            return redirect()->route('seeker.resumes.index')->with('status', 'Upload a resume first to see your skill-gap breakdown.');
        }
        $job->load(['skills', 'employer']);
        $resume->load('skills', 'profile');

        return view('seeker.match', [
            'job' => $job,
            'resume' => $resume,
            'score' => $engine->score($resume, $job),
            'detail' => $engine->evaluate($resume, $job),
        ]);
    }
}
