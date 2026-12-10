<?php

namespace App\Services\Matching;

use App\Models\Alumnus;
use App\Models\Certification;
use App\Models\EmploymentHistory;
use App\Models\JobPosting;
use App\Models\Student;
use App\Services\Career\ExternalJobs;
use App\Support\AcademicPrograms;
use Illuminate\Support\Collection;

/**
 * Weighted, rule-based job matching: a line-for-line port of the C# MatchingEngineService.
 *
 *   Required skills 50 · Program 25 · Certifications 15 · Experience 10
 *
 * Each criterion earns weight × (met ÷ required), capped at the full weight. Criteria the vacancy does not
 * specify are left out, and the score is the share of the specified weight that was earned (0–100).
 * This is a transparent additive formula. It is not a trained model (not Random Forest) and the per-criterion
 * points are additive contributions, not SHAP values.
 */
class MatchingEngine
{
    public const WEIGHTS = ['Required skills' => 50, 'Program' => 25, 'Certifications' => 15, 'Experience' => 10];

    /** Published vacancies used for matching (fictional demonstration vacancies are excluded). */
    public static function publishedQuery()
    {
        return JobPosting::query()->published()->where('description', 'not like', 'DEMO VACANCY.%');
    }

    public function evaluateStudent(Student $student, JobPosting $job): array
    {
        return $this->compare($job, $this->studentFacts($student));
    }

    public function evaluateAlumnus(Alumnus $alumnus, JobPosting $job): array
    {
        return $this->compare($job, $this->alumniFacts($alumnus));
    }

    /**
     * Every published vacancy scored for a student or alumnus, best first. Null when the user has no candidate profile.
     *
     * @return Collection<int, array{job: JobPosting, match: array}>|null
     */
    public function rankForUser(string $userId): ?Collection
    {
        $student = Student::with('skills')->where('user_id', $userId)->first();
        if ($student) {
            $facts = $this->studentFacts($student);
        } else {
            $alumnus = Alumnus::where('user_id', $userId)->first();
            if (! $alumnus) {
                return null;
            }
            $facts = $this->alumniFacts($alumnus);
        }
        $jobs = self::publishedQuery()->with(['jobSkills.skill', 'employer'])->get();

        return $jobs->map(fn (JobPosting $job) => ['job' => $job, 'match' => $this->compare($job, $facts)])
            ->sort(function ($a, $b) {
                return [$b['match']['has_criteria'], $b['match']['score'], $b['job']->posted_date?->timestamp]
                    <=> [$a['match']['has_criteria'], $a['match']['score'], $a['job']->posted_date?->timestamp];
            })->values();
    }

    private function studentFacts(Student $student): array
    {
        $student->loadMissing('skills');
        $now = now();
        $certs = Certification::where('student_id', $student->id)->where('date_issued', '<=', $now)
            ->where(fn ($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $now))
            ->pluck('name')->map(fn ($n) => mb_strtolower(trim($n)))->all();
        $linked = $student->skills->pluck('skill_id')->all();

        return [
            'program' => $student->program,
            'knows' => fn ($jobSkill) => in_array($jobSkill->skill_id, $linked, true),
            'has_cert' => fn (string $name) => in_array(mb_strtolower(trim($name)), $certs, true),
            'years' => function (JobPosting $job) use ($student) {
                $required = $job->jobSkills->where('is_required', true)->pluck('skill_id')->all();

                return (float) ($student->skills->filter(fn ($s) => ! $required || in_array($s->skill_id, $required, true))
                    ->map(fn ($s) => $s->years_of_experience ?? 0)->max() ?? 0);
            },
            'summary' => 'Experience uses the highest recorded years on an eligible skill.',
        ];
    }

    private function alumniFacts(Alumnus $alumnus): array
    {
        $today = now()->startOfDay();
        $covered = null;
        $days = 0;
        foreach (EmploymentHistory::where('alumni_id', $alumnus->id)->orderBy('start_date')->get() as $e) {
            $end = ($e->is_current || ! $e->end_date || $e->end_date->gt($today)) ? $today : $e->end_date;
            $start = ($covered && $covered->gt($e->start_date)) ? $covered : $e->start_date;
            if ($end->lte($start)) {
                continue;
            }
            $days += (int) $start->diffInDays($end);
            $covered = $end;
        }
        $resume = (string) $alumnus->ResumeText;
        $profile = (string) $alumnus->SkillsSummary;
        $years = $days / 365.2425;

        return [
            'program' => $alumnus->program,
            'knows' => fn ($jobSkill) => self::mentions($resume, $jobSkill->skill->name) || self::mentions($profile, $jobSkill->skill->name),
            'has_cert' => fn (string $name) => self::mentions($resume, $name),
            'years' => fn () => $years,
            'summary' => 'Alumni skills use the profile and extracted résumé text. Certificate mentions are self-reported. Experience uses recorded employment dates without counting overlapping periods twice.',
        ];
    }

    public static function mentions(string $text, ?string $term): bool
    {
        $term = trim((string) $term);

        return $term !== '' && (bool) preg_match('/(?<![\p{L}\p{N}_])'.\App\Support\TermPattern::of($term).'(?![\p{L}\p{N}_])/iu', $text);
    }

    public static function criteria(?string $requirements, string $prefix): array
    {
        $out = [];
        foreach (explode("\n", (string) $requirements) as $line) {
            $line = trim($line);
            if (stripos($line, $prefix) === 0) {
                foreach (explode(';', substr($line, strlen($prefix))) as $item) {
                    $item = trim($item);
                    if ($item !== '' && ! in_array(mb_strtolower($item), array_map('mb_strtolower', $out), true)) {
                        $out[] = $item;
                    }
                }
            }
        }

        return $out;
    }

    private function compare(JobPosting $job, array $c): array
    {
        $job->loadMissing('jobSkills.skill');
        $required = $job->jobSkills->where('is_required', true)->sortBy(fn ($s) => $s->skill?->name)->values();
        $matched = $required->filter(fn ($s) => ($c['knows'])($s))->map(fn ($s) => $s->skill->name)->values()->all();
        $missing = $required->reject(fn ($s) => ($c['knows'])($s))->map(fn ($s) => $s->skill->name)->values()->all();
        $programs = self::criteria($job->requirements, 'Program:');
        $certs = self::criteria($job->requirements, 'Certifications:');
        $metCerts = count(array_filter($certs, fn ($n) => ($c['has_cert'])($n)));
        $programMet = collect($programs)->contains(fn ($p) => AcademicPrograms::same($p, $c['program'])) ? 1 : 0;
        $rows = [
            ['Required skills', 50, count($matched), $required->count()],
            ['Program', 25, $programMet, $programs ? 1 : 0],
            ['Certifications', 15, $metCerts, count($certs)],
            ['Experience', 10, ($c['years'])($job), max(0, (int) $job->min_experience_years)],
        ];
        $components = array_map(fn ($r) => self::component(...$r), $rows);
        $specified = array_sum(array_map(fn ($r) => $r[3] > 0 ? $r[1] : 0, $rows));
        $count = count(array_filter($rows, fn ($r) => $r[3] > 0));
        $earned = array_sum(array_column($components, 'value'));

        return [
            'score' => $specified === 0 ? 0.0 : round($earned / $specified * 100, 2),
            'has_criteria' => $specified > 0,
            'components' => $components,
            'specified_weight' => $specified,
            'summary' => $specified === 0
                ? 'This vacancy does not specify required skills, programs, certifications or experience yet, so no match score can be calculated.'
                : "{$c['summary']} The score covers the {$count} of 4 criteria this vacancy specifies.",
            'strengths' => $matched,
            'weaknesses' => $missing,
        ];
    }

    private static function component(string $name, int $weight, float $met, int $required): array
    {
        $fmt = rtrim(rtrim(number_format($met, 2, '.', ''), '0'), '.');

        return [
            'name' => $name,
            'weight' => $weight,
            'importance' => $weight / 100,
            'value' => $required === 0 ? 0.0 : round($weight * min(max($met / $required, 0), 1), 2),
            'specified' => $required > 0,
            'impact' => $required === 0 ? 'Not specified by this vacancy, so it is not counted.' : "Recorded {$fmt} of {$required} required.",
        ];
    }
}
