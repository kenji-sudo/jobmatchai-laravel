<?php

namespace App\Services\Career;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Remote listings from Remotive's public API (port of the C# ExternalJobs service). Refreshed at most
 * every six hours; the last good result is kept so pages still render when the source is unreachable.
 * Only https://remotive.com/remote-jobs/... links are ever shown.
 */
class ExternalJobs
{
    private const SOURCE = 'https://remotive.com/api/remote-jobs?limit=100';

    public static function safeUrl(?string $url): bool
    {
        $p = parse_url((string) $url);

        return ($p['scheme'] ?? '') === 'https' && strcasecmp($p['host'] ?? '', 'remotive.com') === 0
            && ! isset($p['user']) && ! isset($p['port']) && str_starts_with($p['path'] ?? '', '/remote-jobs/');
    }

    /** Demonstration vacancies are marked in their description and never shown as real openings. */
    public static function fictional(?string $description): bool
    {
        return str_starts_with((string) $description, 'DEMO VACANCY.') || str_starts_with((string) $description, 'SAMPLE VACANCY.');
    }

    /** Listings open to applicants in the Philippines (or anywhere in Asia, or worldwide). */
    public static function openToPhilippines(array $job): bool
    {
        return trim($job['location']) === '' || preg_match('/\b(worldwide|anywhere|global|asia|apac|philippines|southeast asia|sea)\b/i', $job['location']);
    }

    /** @return array{checked_at:int, jobs:array, error:?string} */
    public function get(): array
    {
        if (! config('jobmatch.external_jobs')) {
            return ['checked_at' => time(), 'jobs' => [], 'error' => null];
        }

        return Cache::remember('external-jobs:remotive', now()->addHours(6), function () {
            try {
                $response = Http::timeout(8)->acceptJson()->get(self::SOURCE)->throw();
                $jobs = self::parse($response->json() ?? []);
                $result = ['checked_at' => time(), 'jobs' => $jobs, 'error' => $jobs ? null : 'No listings were returned by the source. Open Remotive to check current openings.'];
                Storage::put('external-jobs/remotive.json', json_encode($result));

                return $result;
            } catch (\Throwable) {
                $saved = Storage::exists('external-jobs/remotive.json') ? json_decode(Storage::get('external-jobs/remotive.json'), true) : null;

                return is_array($saved) && isset($saved['jobs']) ? $saved
                    : ['checked_at' => time(), 'jobs' => [], 'error' => 'The job source could not be reached. Open Remotive to check vacancies directly.'];
            }
        });
    }

    public static function parse(array $root): array
    {
        $text = function (array $item, string $key, int $max = 250): string {
            $v = is_string($item[$key] ?? null) ? trim(strip_tags(html_entity_decode($item[$key], ENT_QUOTES | ENT_HTML5))) : '';

            return mb_substr($v, 0, $max);
        };
        $jobs = [];
        foreach (array_slice($root['jobs'] ?? [], 0, 100) as $item) {
            if (! is_array($item) || ! is_int($item['id'] ?? null) || $item['id'] <= 0) {
                continue;
            }
            $url = $text($item, 'url', 1000);
            $title = $text($item, 'title');
            $company = $text($item, 'company_name');
            $published = strtotime($text($item, 'publication_date').' UTC');
            if (! self::safeUrl($url) || $title === '' || $company === '' || ! $published || $published > time() + 300) {
                continue;
            }
            $type = ['full_time' => 'FullTime', 'part_time' => 'PartTime', 'internship' => 'Internship', 'contract' => 'Contract', 'freelance' => 'Freelance'][$text($item, 'job_type')] ?? 'Not specified';
            $jobs[$item['id']] = ['id' => $item['id'], 'title' => $title, 'company' => $company, 'location' => $text($item, 'candidate_required_location'),
                'type' => $type, 'salary' => $text($item, 'salary'), 'published' => $published, 'url' => $url];
        }

        return array_values($jobs);
    }
}
