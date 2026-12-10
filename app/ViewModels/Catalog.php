<?php

namespace App\ViewModels;

use Illuminate\Support\Collection;

/** Port of the C# CatalogModel used by the home, jobs, skills and employer pages. */
class Catalog
{
    public string $query = '';
    public string $where = '';
    public ?string $filter = null;
    public ?string $programFilter = null;
    public string $sort = 'newest';
    public bool $showAllRemote = false;
    public int $hiddenRemote = 0;
    public Collection $board;
    public ?array $selected = null;
    public ?array $mySkills = null;
    public ?array $matchScores = null;
    public ?array $external = null;
    public Collection $skills;
    public Collection $employers;
    public ?string $error = null;

    public function __construct()
    {
        $this->board = collect();
        $this->skills = collect();
        $this->employers = collect();
    }

    public function scoreFor(string $jobId): ?float
    {
        return $this->matchScores[$jobId] ?? null;
    }

    /** /jobs links that keep the current search, filters and sort. */
    public function jobsUrl(?string $selected = null, ?bool $allRemote = null): string
    {
        $q = array_filter(['q' => $this->query, 'where' => $this->where, 'type' => $this->filter, 'program' => $this->programFilter ?? 'all'], fn ($v) => trim((string) $v) !== '');
        if ($this->sort !== 'newest') {
            $q['sort'] = $this->sort;
        }
        if ($allRemote ?? $this->showAllRemote) {
            $q['remote'] = 'all';
        }
        if ($selected) {
            $q['id'] = $selected;
        }

        return '/jobs'.($q ? '?'.http_build_query($q, '', '&', PHP_QUERY_RFC3986) : '').($selected ? '#job-'.$selected : '');
    }
}
