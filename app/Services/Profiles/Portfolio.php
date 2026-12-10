<?php

namespace App\Services\Profiles;

use App\Models\Employer;
use App\Models\JobPosting;
use App\Models\PortfolioItem;
use App\Models\RecruitmentApplication;
use App\Models\User;
use App\Services\AI\PiiMasker;
use Illuminate\Support\Collection;

/** Portfolio visibility (port of C# PortfolioController): employers see masked items until they shortlist. */
class Portfolio
{
    public const REVEAL_STATUSES = ['Shortlisted', 'Interview', 'Offered', 'Hired'];

    public function __construct(private PiiMasker $masker) {}

    private function view(PortfolioItem $p, bool $masked): object
    {
        return (object) ['id' => $p->id, 'item_type' => $p->item_type, 'year' => $p->year, 'masked' => $masked,
            'title' => $masked ? $this->masker->mask($p->title) : $p->title,
            'description' => $masked ? ($p->description === null ? null : $this->masker->mask($p->description)) : $p->description,
            'link_url' => $masked ? null : $p->link_url];
    }

    public function own(User $me): Collection
    {
        return PortfolioItem::query()->where('user_id', $me->id)->orderByDesc('year')->orderByDesc('created_at')->get()->map(fn ($p) => $this->view($p, false));
    }

    /** Null when the viewer may not see this candidate's portfolio. */
    public function forViewer(User $viewer, string $userId): ?Collection
    {
        if ($viewer->id === $userId) {
            return $this->own($viewer);
        }
        $reveal = true;
        if ($viewer->hasRole(User::EMPLOYER)) {
            $jobs = JobPosting::query()->whereIn('employer_id', Employer::query()->where('user_id', $viewer->id)->select('id'))->select('id');
            $statuses = RecruitmentApplication::query()->where('CandidateUserId', $userId)->whereIn('JobId', $jobs)->pluck('Status');
            if ($statuses->isEmpty()) {
                return null;
            }
            $reveal = $statuses->intersect(self::REVEAL_STATUSES)->isNotEmpty();
        } elseif (! $viewer->isStaff()) {
            return null;
        }

        return PortfolioItem::query()->where('user_id', $userId)->orderByDesc('year')->orderByDesc('created_at')->get()->map(fn ($p) => $this->view($p, ! $reveal));
    }
}
