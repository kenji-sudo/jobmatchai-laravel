<?php

namespace App\Services\Career;

use App\Models\JobPosting;
use App\Models\Student;
use App\Models\User;
use App\Services\Matching\MatchingEngine;
use Illuminate\Support\Collection;

/**
 * The public job board (C# api/jobboard + HomeController helpers): published vacancies with their company,
 * industry and required skills. Fictional demonstration vacancies are never listed as real openings.
 */
class JobBoard
{
    public function __construct(private readonly MatchingEngine $engine) {}

    /** @return Collection<int, array{job: JobPosting, company: string, industry: string, skills: Collection}> */
    public function items(): Collection
    {
        return JobPosting::query()->published()->with(['employer', 'jobSkills.skill'])
            ->orderByDesc('posted_date')->limit(300)->get()
            ->reject(fn (JobPosting $j) => ExternalJobs::fictional($j->description))
            ->map(fn (JobPosting $j) => self::item($j))->values();
    }

    public static function item(JobPosting $j): array
    {
        return [
            'job' => $j,
            'company' => $j->employer?->company_name ?? '',
            'industry' => $j->employer?->industry ?? '',
            'skills' => $j->jobSkills->where('is_required', true)
                ->map(fn ($s) => ['id' => $s->skill_id, 'name' => $s->skill?->name])->sortBy('name')->values(),
        ];
    }

    /** A signed-in student's linked skill ids, or null for everyone else (no badges are shown). */
    public function mySkills(?User $user): ?array
    {
        if (! $user || $user->role !== User::STUDENT) {
            return null;
        }
        $student = Student::where('user_id', $user->id)->first();

        return $student ? $student->skills()->pluck('skill_id')->all() : null;
    }

    /** A student's or alumnus's weighted score per vacancy id (only vacancies with criteria), or null. */
    public function matchScores(?User $user): ?array
    {
        if (! $user || ! $user->isCandidate()) {
            return null;
        }
        $ranked = $this->engine->rankForUser($user->id);

        return $ranked?->filter(fn ($r) => $r['match']['has_criteria'])
            ->mapWithKeys(fn ($r) => [$r['job']->id => $r['match']['score']])->all();
    }
}
