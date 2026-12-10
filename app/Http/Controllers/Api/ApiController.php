<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobPosting;
use App\Models\User;
use App\Services\AI\MatchingEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * REST API (token-based, Laravel Sanctum) replacing the C# JWT endpoints for
 * mobile or third-party clients. Web portals use session authentication.
 */
class ApiController extends Controller
{
    public function token(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required', 'device_name' => 'required|string|max:60']);
        $key = 'api-login:'.strtolower($data['email']).'|'.$request->ip();
        abort_if(RateLimiter::tooManyAttempts($key, 5), 429, 'Too many attempts.');

        $user = User::where('email', strtolower($data['email']))->first();
        if (! $user || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Invalid credentials.']);
        }
        RateLimiter::clear($key);

        return response()->json([
            'token' => $user->createToken($data['device_name'], [$user->role->value])->plainTextToken,
            'user' => ['id' => $user->id, 'name' => $user->name, 'role' => $user->role->value],
        ]);
    }

    public function revoke(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function me(Request $request)
    {
        $user = $request->user()->load('profile');

        return [
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role->value,
            'company_name' => $user->company_name, 'privacy_consent_at' => $user->privacy_consent_at,
            'profile' => $user->profile?->only(['seeker_type', 'full_name', 'academic_program', 'graduation_year', 'years_of_experience']),
        ];
    }

    public function jobs(Request $request)
    {
        return JobPosting::open()->with(['employer:id,company_name', 'skills:id,canonical_name,category'])
            ->latest()->paginate(20)->through(fn (JobPosting $j) => $this->jobResource($j));
    }

    public function job(JobPosting $job)
    {
        abort_unless($job->isOpen(), 404);

        return $this->jobResource($job->load(['employer', 'skills']));
    }

    public function recommendations(Request $request, MatchingEngine $engine)
    {
        $resume = $request->user()->profile?->primaryResume;
        abort_unless($resume?->extracted_text, 422, 'Upload and process a primary resume first.');

        return $engine->rankJobs($resume->load('skills', 'profile'), JobPosting::open()->with(['skills', 'employer'])->get())
            ->map(fn ($m) => [
                'job' => $this->jobResource($m->jobPosting),
                'match_score' => $m->rf_match_score,
                'cosine_similarity' => $m->cosine_similarity,
                'model_version' => $m->model_version,
                'shap_feature_weights' => $m->shap_feature_weights,
                'missing_skills_summary' => $m->missing_skills_summary,
            ]);
    }

    private function jobResource(JobPosting $j): array
    {
        return [
            'id' => $j->id, 'title' => $j->title, 'company' => $j->employer?->company_name,
            'employment_type' => $j->employment_type->value, 'location' => $j->location,
            'salary_benefits' => $j->salary_benefits, 'deadline' => $j->deadline?->toDateString(),
            'target_programs' => $j->target_programs, 'description' => $j->description,
            'skills' => $j->skills->map(fn ($s) => ['name' => $s->canonical_name, 'category' => $s->category->value,
                'required' => (bool) $s->pivot->is_required, 'weight' => $s->pivot->priority_weight])->values(),
        ];
    }
}
