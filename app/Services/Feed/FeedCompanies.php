<?php

namespace App\Services\Feed;

use App\Models\CompanyFollow;
use App\Models\Employer;
use App\Models\FeedPost;
use Illuminate\Support\Collection;

/** Verified companies for the feed and company pages (C# api/feed/companies): followed first, then most active. */
class FeedCompanies
{
    /** @return Collection<int, array{employer_id:string, company_name:string, industry:string, posts:int, following:bool}> */
    public function forUser(string $userId): Collection
    {
        $employers = Employer::where('user_id', '!=', $userId)
            ->whereHas('verification', fn ($q) => $q->where('Verified', true))->get();
        $posts = FeedPost::where('Hidden', false)->whereIn('EmployerId', $employers->pluck('id'))
            ->selectRaw('"EmployerId" as e, COUNT(*) as n')->groupBy('EmployerId')->pluck('n', 'e');
        $following = CompanyFollow::where('UserId', $userId)->pluck('EmployerId')->all();

        return $employers->map(fn ($e) => [
            'employer_id' => $e->id, 'company_name' => $e->company_name, 'industry' => $e->industry,
            'posts' => (int) ($posts[$e->id] ?? 0), 'following' => in_array($e->id, $following, true),
        ])->sort(fn ($a, $b) => [$b['following'], $b['posts'], $a['company_name']] <=> [$a['following'], $a['posts'], $b['company_name']])
            ->take(30)->values();
    }
}
