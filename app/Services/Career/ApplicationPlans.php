<?php

namespace App\Services\Career;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Personal tracker for external (Remotive) jobs (port of C# ExternalApplicationPlans).
 * "Applied" here is self-reported by the candidate, never an employer decision.
 */
class ApplicationPlans
{
    public const APPLIED = 'Applied · marked by you';

    private function path(string $user): string
    {
        return 'application-plans/'.str_replace('-', '', $user).'.json';
    }

    public function get(string $user, array $suggestions): array
    {
        return Cache::lock('plans:'.$user, 5)->block(5, function () use ($user, $suggestions) {
            $disk = Storage::disk('local');
            if ($disk->exists($this->path($user))) {
                if ($disk->size($this->path($user)) > 1024 * 1024) {
                    return [];
                }
                $plans = json_decode((string) $disk->get($this->path($user)), true);
                $plans = is_array($plans) ? $plans : [];
            } else {
                $plans = [];
                foreach (array_slice(array_values($suggestions), 0, 3) as $j) {
                    if (ExternalJobs::safeUrl($j['url'] ?? null)) {
                        $plans[] = ['job_id' => $j['id'], 'title' => $j['title'], 'company' => $j['company'], 'location' => $j['location'],
                            'url' => $j['url'], 'status' => 'Planned', 'created_at' => now()->toIso8601String()];
                    }
                }
                if ($plans) {
                    $disk->put($this->path($user), json_encode($plans));
                }
            }

            return array_values(array_filter($plans, fn ($p) => ExternalJobs::safeUrl($p['url'] ?? null) && in_array($p['status'] ?? '', ['Planned', self::APPLIED], true)));
        });
    }

    public function markApplied(string $user, int $jobId): void
    {
        Cache::lock('plans:'.$user, 5)->block(5, function () use ($user, $jobId) {
            $disk = Storage::disk('local');
            $plans = $disk->exists($this->path($user)) ? json_decode((string) $disk->get($this->path($user)), true) : null;
            foreach ((array) $plans as $i => $p) {
                if (($p['job_id'] ?? null) === $jobId && ExternalJobs::safeUrl($p['url'] ?? null)) {
                    $plans[$i]['status'] = self::APPLIED;
                    $disk->put($this->path($user), json_encode($plans));

                    return;
                }
            }
            throw new RuntimeException('This opportunity is not in your plan.');
        });
    }
}
