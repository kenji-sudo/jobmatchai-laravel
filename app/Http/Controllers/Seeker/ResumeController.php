<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessResume;
use App\Models\Resume;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ResumeController extends Controller
{
    public function index(Request $request)
    {
        return view('seeker.resumes.index', [
            'resumes' => $request->user()->profile->resumes()->withCount('skills')->latest()->get(),
            'max' => config('jobmatch.resume.max_versions'),
        ]);
    }

    public function store(Request $request)
    {
        $profile = $request->user()->profile;
        $request->validate([
            'resume' => ['required', 'file', 'mimes:pdf,docx', 'max:'.config('jobmatch.resume.max_kb')],
        ]);
        if ($profile->resumes()->count() >= config('jobmatch.resume.max_versions')) {
            return back()->withErrors(['resume' => 'You can keep up to '.config('jobmatch.resume.max_versions').' resume versions. Delete one first.']);
        }

        $file = $request->file('resume');
        $resume = DB::transaction(function () use ($profile, $file) {
            $path = $file->store('resumes/'.$profile->id, config('jobmatch.resume.disk'));

            return $profile->resumes()->create([
                'original_filename' => mb_substr($file->getClientOriginalName(), 0, 200),
                'storage_path' => $path,
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'is_primary' => ! $profile->resumes()->where('is_primary', true)->exists(),
            ]);
        });

        try {
            ProcessResume::dispatch($resume);
        } catch (\RuntimeException $e) {
            // Sync queue: the extractor rejected the file (e.g. scanned PDF). Remove it and report.
            Storage::disk(config('jobmatch.resume.disk'))->delete($resume->storage_path);
            $resume->delete();

            return back()->withErrors(['resume' => $e->getMessage()]);
        }

        return redirect()->route('seeker.resumes.show', $resume)->with('status', 'Resume uploaded and analysed.');
    }

    public function show(Request $request, Resume $resume)
    {
        $this->authorizeOwner($request, $resume);
        $resume->load('skills');

        return view('seeker.resumes.show', compact('resume'));
    }

    public function makePrimary(Request $request, Resume $resume)
    {
        $this->authorizeOwner($request, $resume);
        DB::transaction(function () use ($resume) {
            Resume::where('job_seeker_profile_id', $resume->job_seeker_profile_id)->update(['is_primary' => false]);
            $resume->update(['is_primary' => true]);
        });

        return back()->with('status', 'Primary resume updated.');
    }

    public function download(Request $request, Resume $resume)
    {
        $this->authorizeOwner($request, $resume);

        return Storage::disk(config('jobmatch.resume.disk'))->download($resume->storage_path, $resume->original_filename);
    }

    public function destroy(Request $request, Resume $resume)
    {
        $this->authorizeOwner($request, $resume);
        if ($resume->profile->applications()->where('resume_id', $resume->id)->exists()) {
            return back()->withErrors(['resume' => 'This version was submitted with an application and must be kept for the employer.']);
        }

        DB::transaction(function () use ($resume) {
            $wasPrimary = $resume->is_primary;
            $profileId = $resume->job_seeker_profile_id;
            Storage::disk(config('jobmatch.resume.disk'))->delete($resume->storage_path);
            $resume->delete();
            if ($wasPrimary) {
                Resume::where('job_seeker_profile_id', $profileId)->latest()->first()?->update(['is_primary' => true]);
            }
        });

        return redirect()->route('seeker.resumes.index')->with('status', 'Resume deleted.');
    }

    private function authorizeOwner(Request $request, Resume $resume): void
    {
        abort_unless($resume->job_seeker_profile_id === $request->user()->profile?->id, 404);
    }
}
