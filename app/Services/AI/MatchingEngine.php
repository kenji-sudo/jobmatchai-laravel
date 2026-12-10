<?php

namespace App\Services\AI;

use App\Enums\SkillCategory;
use App\Models\JobPosting;
use App\Models\MatchScore;
use App\Models\Resume;
use Illuminate\Support\Collection;

/**
 * Hybrid matching + explainable AI (thesis Process 4.0).
 *
 * Port of the C# MatchingEngineService formula with one added criterion
 * (semantic cosine similarity). Each criterion i yields x_i in [0,1]; the score is
 *     score = 100 * sum(w_i * x_i) / sum(w_i over criteria the vacancy specifies).
 * Because the model is additive, the Shapley value of criterion i against an
 * empty-candidate baseline (x = 0) is exactly phi_i = 100 * w_i * x_i / W, so
 * sum(phi) == score. These are the values stored in shap_feature_weights.
 */
class MatchingEngine
{
    public function score(Resume $resume, JobPosting $job): MatchScore
    {
        $resume->loadMissing(['skills', 'profile']);
        $job->loadMissing('skills');

        $result = $this->evaluate($resume, $job);

        return MatchScore::updateOrCreate(
            ['resume_id' => $resume->id, 'job_posting_id' => $job->id],
            [
                'cosine_similarity' => round($result['cosine'], 4),
                'rf_match_score' => $result['score'],
                'model_version' => config('jobmatch.model_version'),
                'shap_feature_weights' => $result['contributions'],
                'missing_skills_summary' => $result['missing'] ? 'Missing: '.implode(', ', $result['missing']) : null,
            ],
        );
    }

    /**
     * Ranks the given open jobs for one resume, best first.
     *
     * @param  Collection<int, JobPosting>  $jobs
     * @return Collection<int, MatchScore>
     */
    public function rankJobs(Resume $resume, Collection $jobs): Collection
    {
        return $jobs->map(fn (JobPosting $job) => $this->score($resume, $job)->setRelation('jobPosting', $job))
            ->sortByDesc('rf_match_score')->values();
    }

    /** @return array{score: float, cosine: float, contributions: list<array<string,mixed>>, matched: list<string>, missing: list<string>} */
    public function evaluate(Resume $resume, JobPosting $job): array
    {
        $weights = config('jobmatch.weights');
        $candidateSkills = $resume->skills->keyBy('id');
        $profile = $resume->profile;

        $isCert = fn ($s) => $s->category === SkillCategory::Certification;
        $requiredSkills = $job->skills->filter(fn ($s) => $s->pivot->is_required && ! $isCert($s));
        $requiredCerts = $job->skills->filter(fn ($s) => $s->pivot->is_required && $isCert($s));
        $preferred = $job->skills->filter(fn ($s) => ! $s->pivot->is_required);

        // Required skills, weighted by each skill's priority (1-5).
        $totalPriority = $requiredSkills->sum(fn ($s) => $s->pivot->priority_weight);
        $earnedPriority = $requiredSkills->filter(fn ($s) => $candidateSkills->has($s->id))
            ->sum(fn ($s) => $s->pivot->priority_weight);

        $cosine = EmbeddingService::cosine($resume->embedding, $job->embedding);
        $floor = config('jobmatch.embedding.cosine_floor');
        $ceiling = config('jobmatch.embedding.cosine_ceiling');

        $programs = array_filter($job->target_programs ?? []);
        $programMet = $profile && $profile->academic_program
            && collect($programs)->contains(fn ($p) => self::sameProgram($p, $profile->academic_program));

        $minYears = max(0.0, (float) $job->min_experience_years);
        $years = (float) ($profile->years_of_experience ?? 0);

        $criteria = [
            ['skills', 'Required skills', $totalPriority > 0, $totalPriority > 0 ? $earnedPriority / $totalPriority : 0,
                sprintf('Matched %d of %d required skills.', $requiredSkills->filter(fn ($s) => $candidateSkills->has($s->id))->count(), $requiredSkills->count())],
            ['semantic', 'Semantic similarity', true, self::clamp(($cosine - $floor) / max(0.0001, $ceiling - $floor)),
                sprintf('Resume/job text cosine similarity %.2f.', $cosine)],
            ['program', 'Academic program', count($programs) > 0, $programMet ? 1 : 0,
                $programMet ? 'Program matches a target program.' : 'Program is not one of: '.implode(', ', $programs).'.'],
            ['certifications', 'Certifications', $requiredCerts->isNotEmpty(),
                $requiredCerts->isEmpty() ? 0 : $requiredCerts->filter(fn ($s) => $candidateSkills->has($s->id))->count() / $requiredCerts->count(),
                sprintf('Holds %d of %d required certifications.', $requiredCerts->filter(fn ($s) => $candidateSkills->has($s->id))->count(), $requiredCerts->count())],
            ['experience', 'Experience', $minYears > 0, $minYears > 0 ? self::clamp($years / $minYears) : 0,
                sprintf('%.1f of %.1f required years.', $years, $minYears)],
        ];

        $specifiedWeight = collect($criteria)->filter(fn ($c) => $c[2])->sum(fn ($c) => $weights[$c[0]]);
        $contributions = [];
        $score = 0.0;
        foreach ($criteria as [$key, $label, $specified, $x, $detail]) {
            $w = $weights[$key];
            $phi = ($specified && $specifiedWeight > 0) ? 100 * $w * $x / $specifiedWeight : 0.0;
            $max = ($specified && $specifiedWeight > 0) ? 100 * $w / $specifiedWeight : 0.0;
            $score += $phi;
            $contributions[] = [
                'feature' => $key,
                'label' => $label,
                'specified' => $specified,
                'feature_value' => round($x, 4),
                'shap_value' => round($phi, 2),
                'max_points' => round($max, 2),
                'points_lost' => round($max - $phi, 2),
                'detail' => $specified ? $detail : 'Not specified by this vacancy, so it is not counted.',
            ];
        }

        $missing = $requiredSkills->merge($requiredCerts)->reject(fn ($s) => $candidateSkills->has($s->id))
            ->pluck('canonical_name')->values()->all();
        $missingPreferred = $preferred->reject(fn ($s) => $candidateSkills->has($s->id))->pluck('canonical_name')->values()->all();
        if ($missingPreferred) {
            $missing = array_merge($missing, array_map(fn ($n) => $n.' (preferred)', $missingPreferred));
        }

        return [
            'score' => round($score, 2),
            'cosine' => $cosine,
            'contributions' => $contributions,
            'matched' => $job->skills->filter(fn ($s) => $candidateSkills->has($s->id))->pluck('canonical_name')->values()->all(),
            'missing' => $missing,
        ];
    }

    /** Same idea as C# AcademicPrograms.SameProgram: compare ignoring case, punctuation and "BS"/"Bachelor of Science". */
    public static function sameProgram(string $a, string $b): bool
    {
        $norm = fn ($s) => preg_replace('/[^a-z]/', '', preg_replace('/^\s*(bachelor\s+of\s+science|b\.?s\.?)(\s+in)?\b/', '', mb_strtolower($s)));

        return $norm($a) !== '' && $norm($a) === $norm($b);
    }

    private static function clamp(float $v): float
    {
        return max(0.0, min(1.0, $v));
    }
}
