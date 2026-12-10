<?php

namespace App\Http\Controllers;

use App\Models\CompanyFollow;
use App\Models\Employer;
use App\Models\EmployerVerification;
use App\Models\FeedComment;
use App\Models\FeedPost;
use App\Models\FeedReaction;
use App\Models\FeedReport;
use App\Models\JobPosting;
use App\Models\User;
use App\Models\WorkflowAudit;
use App\Services\Career\JobBoard;
use App\Services\Feed\FeedCompanies;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * LinkedIn-style feed (port of the C# web FeedController and api/feed). Verified employers and the Placement Office post;
 * everyone signed in can like, comment, follow companies and report. Posts appear at once; staff hide reported content.
 */
class FeedController extends Controller
{
    public const PLACEMENT_OFFICE = 'WCC Placement Office';
    public const REASONS = ['Asks for a fee or payment', 'Scam, fake job or misleading offer', 'Asks for personal or financial information',
        'Harassment or hateful content', 'Spam or off-topic'];
    private const PAGE = 20;
    private const COMMENTS_SHOWN = 20;

    /** Posts from the Placement Office, and from employers that are still verified. */
    private function visible()
    {
        return FeedPost::query()->where('Hidden', false)->where(fn ($q) => $q->whereNull('EmployerId')
            ->orWhereIn('EmployerId', EmployerVerification::query()->where('Verified', true)->select('EmployerId')));
    }

    private function back(Request $request, ?string $postId = null)
    {
        $target = (string) $request->input('returnUrl', '');
        $target = str_starts_with($target, '/') && ! str_starts_with($target, '//') && ! str_contains($target, '\\') ? $target : '/feed';

        return redirect($postId && ! str_contains($target, '#') ? "{$target}#post-{$postId}" : $target);
    }

    private function ownEmployer(User $me): ?Employer
    {
        return $me->hasRole(User::EMPLOYER) ? Employer::query()->with('verification')->where('user_id', $me->id)->first() : null;
    }

    public function index(Request $request, FeedCompanies $companies, JobBoard $board)
    {
        $me = $this->me();
        $filter = $request->query('filter') === 'following' ? 'following' : 'all';
        $company = (string) $request->query('company', '');
        $q = $this->visible();
        if ($filter === 'following') {
            $q->whereIn('EmployerId', CompanyFollow::query()->where('UserId', $me->id)->select('EmployerId'));
        }
        if ($company !== '') {
            $q->where('EmployerId', $company);
        }
        if (($before = $request->query('before')) && strtotime((string) $before)) {
            $q->where('CreatedAt', '<', Carbon::parse((string) $before)->utc());
        }
        $posts = $this->describe($q->orderByDesc('CreatedAt')->limit(self::PAGE)->get(), $me);
        $companyList = $companies->forUser($me->id);
        $items = $board->items();
        $canPost = $me->isStaff();
        $blocked = null;
        $myJobs = collect();
        if ($me->hasRole(User::EMPLOYER)) {
            $own = $this->ownEmployer($me);
            $canPost = (bool) $own?->isVerified();
            $blocked = ! $own ? 'Create your company profile to post updates.' : ($canPost ? null : 'You can post once the Placement Office verifies your company.');
            $myJobs = $own ? $items->filter(fn ($i) => (string) $i['job']->employer_id === (string) $own->id)->values() : collect();
        }
        $scores = $board->matchScores($me) ?: null;
        $jobs = ($scores ? $items->sortByDesc(fn ($i) => [$scores[(string) $i['job']->id] ?? -1, $i['job']->posted_date?->timestamp]) : $items)->take(3)->values();

        return view('feed.index', [
            'posts' => $posts, 'filter' => $filter, 'company' => $company,
            'companyName' => $company !== '' ? ($companyList->firstWhere('employer_id', $company)['company_name'] ?? Employer::query()->whereKey($company)->value('company_name')) : null,
            'nextBefore' => $posts->count() === self::PAGE ? $posts->last()->created_at : null,
            'companies' => $companyList, 'jobs' => $jobs, 'scores' => $scores, 'canPost' => $canPost, 'blocked' => $blocked, 'myJobs' => $myJobs,
            'employer' => $me->hasRole(User::EMPLOYER),
        ]);
    }

    /** @return Collection<int, object> */
    private function describe(Collection $posts, User $me): Collection
    {
        $ids = $posts->pluck('Id')->all();
        $employerIds = $posts->pluck('EmployerId')->filter()->unique()->values()->all();
        $employers = Employer::query()->whereIn('id', $employerIds)->get()->keyBy(fn ($e) => (string) $e->id);
        $likes = FeedReaction::query()->whereIn('PostId', $ids)->selectRaw('"PostId" as p, count(*) as n')->groupBy('PostId')->pluck('n', 'p');
        $liked = FeedReaction::query()->whereIn('PostId', $ids)->where('UserId', $me->id)->pluck('PostId')->map(fn ($i) => (string) $i)->all();
        $following = CompanyFollow::query()->where('UserId', $me->id)->whereIn('EmployerId', $employerIds)->pluck('EmployerId')->map(fn ($i) => (string) $i)->all();
        $comments = FeedComment::query()->whereIn('PostId', $ids)->where('Hidden', false)->orderBy('CreatedAt')->get()->groupBy(fn ($c) => (string) $c->PostId);
        $jobs = JobPosting::query()->published()->whereIn('id', $posts->pluck('JobId')->filter()->all())->get()->keyBy(fn ($j) => (string) $j->id);

        return $posts->map(function (FeedPost $p) use ($employers, $likes, $liked, $following, $comments, $jobs, $me) {
            $employer = $p->EmployerId ? $employers[(string) $p->EmployerId] ?? null : null;
            $thread = $comments[(string) $p->Id] ?? collect();

            return (object) [
                'id' => (string) $p->Id, 'employer_id' => $p->EmployerId ? (string) $p->EmployerId : null,
                'author' => $employer?->company_name ?? self::PLACEMENT_OFFICE, 'office' => $p->EmployerId === null, 'industry' => $employer?->industry,
                'body' => $p->Body, 'created_at' => $p->CreatedAt, 'likes' => (int) ($likes[$p->Id] ?? 0),
                'liked' => in_array((string) $p->Id, $liked, true), 'mine' => (string) $p->AuthorUserId === (string) $me->id,
                'following' => $p->EmployerId && in_array((string) $p->EmployerId, $following, true),
                'job' => $p->JobId ? $jobs[(string) $p->JobId] ?? null : null,
                'comment_count' => $thread->count(),
                'comments' => $thread->slice(-self::COMMENTS_SHOWN)->map(fn ($c) => (object) ['id' => (string) $c->Id, 'author' => $c->AuthorName,
                    'body' => $c->Body, 'created_at' => $c->CreatedAt, 'mine' => (string) $c->AuthorUserId === (string) $me->id])->values(),
            ];
        });
    }

    public function publish(Request $request)
    {
        $body = trim((string) $request->input('body', ''));
        if ($body === '' || mb_strlen($body) > 3000) {
            return redirect('/feed')->with(['Error' => 'Write a post of up to 3,000 characters.', 'PostDraft' => mb_substr((string) $request->input('body', ''), 0, 3000)]);
        }
        $me = $this->me();
        $jobId = (string) $request->input('jobId', '') ?: null;
        $employerId = null;
        if ($me->hasRole(User::EMPLOYER)) {
            $own = $this->ownEmployer($me);
            if (! $own?->isVerified()) {
                return redirect('/feed')->with(['Error' => 'Your company must be verified by the Placement Office before you can post.', 'PostDraft' => $body]);
            }
            $employerId = $own->id;
            if ($jobId && ! JobPosting::query()->published()->whereKey($jobId)->where('employer_id', $own->id)->exists()) {
                return redirect('/feed')->with(['Error' => 'Attach one of your published vacancies.', 'PostDraft' => $body]);
            }
        } elseif (! $me->isStaff()) {
            abort(403);
        } elseif ($jobId) {
            return redirect('/feed')->with(['Error' => 'Placement Office posts cannot attach a vacancy.', 'PostDraft' => $body]);
        }
        $post = FeedPost::create(['AuthorUserId' => $me->id, 'EmployerId' => $employerId, 'Body' => $body, 'JobId' => $employerId ? $jobId : null,
            'CreatedAt' => now(), 'Hidden' => false]);
        WorkflowAudit::record($me->id, 'Feed post published', (string) $post->Id);

        return redirect('/feed')->with('Success', 'Your post is live.');
    }

    public function delete(Request $request, string $id)
    {
        $post = FeedPost::query()->find($id);
        if (! $post) {
            return $this->back($request)->with('Error', 'That post no longer exists.');
        }
        abort_unless((string) $post->AuthorUserId === (string) $this->me()->id, 403);
        $post->delete();
        WorkflowAudit::record($this->me()->id, 'Feed post deleted by author', $id);

        return $this->back($request)->with('Success', 'Post deleted.');
    }

    public function like(Request $request, string $id)
    {
        $me = $this->me();
        $json = str_contains((string) $request->header('Accept'), 'application/json');
        if (! $this->visible()->whereKey($id)->exists()) {
            return $json ? response()->json(['error' => 'That post is no longer available.'], 409) : $this->back($request)->with('Error', 'That post is no longer available.');
        }
        $existing = FeedReaction::query()->where('PostId', $id)->where('UserId', $me->id);
        $liked = ! $existing->exists();
        try {
            $liked ? FeedReaction::create(['PostId' => $id, 'UserId' => $me->id, 'CreatedAt' => now()]) : $existing->delete();
        } catch (QueryException) {
            // A double click raced the same toggle; the stored state is returned below.
        }
        $result = ['liked' => FeedReaction::query()->where('PostId', $id)->where('UserId', $me->id)->exists(), 'likes' => FeedReaction::query()->where('PostId', $id)->count()];

        return $json ? response()->json($result) : $this->back($request, $id);
    }

    public function comment(Request $request, string $id)
    {
        $body = trim((string) $request->input('body', ''));
        if ($body === '' || mb_strlen($body) > 1000) {
            return $this->back($request, $id)->with('Error', 'Write a comment of up to 1,000 characters.');
        }
        if (! $this->visible()->whereKey($id)->exists()) {
            return $this->back($request)->with('Error', 'That post is no longer available.');
        }
        $me = $this->me();
        // Employers comment as their company and staff as the Placement Office, so candidates know who replies.
        $name = $me->full_name;
        if ($me->hasRole(User::EMPLOYER) && ($company = Employer::query()->where('user_id', $me->id)->value('company_name'))) {
            $name = $company;
        } elseif ($me->isStaff()) {
            $name = self::PLACEMENT_OFFICE;
        }
        FeedComment::create(['PostId' => $id, 'AuthorUserId' => $me->id, 'AuthorName' => $name, 'Body' => $body, 'CreatedAt' => now(), 'Hidden' => false]);

        return $this->back($request, $id);
    }

    public function deleteComment(Request $request, string $id)
    {
        $comment = FeedComment::query()->find($id);
        if ($comment) {
            abort_unless((string) $comment->AuthorUserId === (string) $this->me()->id, 403);
            $comment->delete();
        }

        return $this->back($request, (string) $request->input('postId') ?: null)->with('Success', 'Comment deleted.');
    }

    public function report(Request $request, string $id)
    {
        $reason = $request->input('reason');
        $text = implode(' — ', array_filter([$reason, trim((string) $request->input('details', ''))], fn ($s) => $s !== null && $s !== ''));
        if (! in_array($reason, self::REASONS, true) || mb_strlen($text) > 500) {
            return $this->back($request, $id)->with('Error', 'Choose a reason for the report.');
        }
        $me = $this->me();
        $post = $this->visible()->whereKey($id)->first();
        abort_unless($post, 404);
        $commentId = (string) $request->input('commentId', '') ?: null;
        if ($commentId) {
            $comment = FeedComment::query()->whereKey($commentId)->where('PostId', $id)->where('Hidden', false)->first();
            abort_unless($comment, 404);
            if ((string) $comment->AuthorUserId === (string) $me->id) {
                return $this->back($request, $id)->with('Error', 'You cannot report your own comment.');
            }
        } elseif ((string) $post->AuthorUserId === (string) $me->id) {
            return $this->back($request, $id)->with('Error', 'You cannot report your own post.');
        }
        $dupe = FeedReport::query()->where('PostId', $id)->where('ReporterUserId', $me->id)
            ->when($commentId, fn ($q) => $q->where('CommentId', $commentId), fn ($q) => $q->whereNull('CommentId'))->exists();
        if ($dupe) {
            return $this->back($request, $id)->with('Error', 'You have already reported this. The Placement Office will review it.');
        }
        $report = FeedReport::create(['PostId' => $id, 'CommentId' => $commentId, 'ReporterUserId' => $me->id, 'Reason' => $text, 'CreatedAt' => now(), 'Resolved' => false]);
        WorkflowAudit::record($me->id, $commentId ? 'Feed comment reported' : 'Feed post reported', (string) $report->Id);

        return $this->back($request, $id)->with('Success', 'Thanks. The Placement Office will review your report.');
    }

    public function follow(Request $request, string $employerId)
    {
        abort_unless(EmployerVerification::query()->whereKey($employerId)->where('Verified', true)->exists(), 404);
        $me = $this->me();
        $existing = CompanyFollow::query()->where('EmployerId', $employerId)->where('UserId', $me->id);
        try {
            $existing->exists() ? $existing->delete() : CompanyFollow::create(['EmployerId' => $employerId, 'UserId' => $me->id, 'CreatedAt' => now()]);
        } catch (QueryException) {
            // Concurrent toggle; the stored state stands.
        }

        return $this->back($request);
    }

    // ---------- Staff moderation ----------

    public function reports()
    {
        $reports = FeedReport::query()->where('Resolved', false)->orderBy('CreatedAt')->limit(200)->get();
        $posts = FeedPost::query()->whereIn('Id', $reports->pluck('PostId'))->get()->keyBy(fn ($p) => (string) $p->Id);
        $comments = FeedComment::query()->whereIn('Id', $reports->pluck('CommentId')->filter())->get()->keyBy(fn ($c) => (string) $c->Id);
        $employers = Employer::query()->whereIn('id', $posts->pluck('EmployerId')->filter())->pluck('company_name', 'id');
        $preview = fn (string $t) => mb_strlen($t) > 280 ? mb_substr($t, 0, 280).'…' : $t;
        $rows = $reports->filter(fn ($r) => isset($posts[(string) $r->PostId]))->map(function ($r) use ($posts, $comments, $employers, $preview) {
            $post = $posts[(string) $r->PostId];
            if ($r->CommentId && ($c = $comments[(string) $r->CommentId] ?? null)) {
                return (object) ['id' => (string) $r->Id, 'post_id' => (string) $r->PostId, 'comment_id' => (string) $r->CommentId, 'reason' => $r->Reason,
                    'created_at' => $r->CreatedAt, 'author' => $c->AuthorName, 'preview' => $preview($c->Body), 'hidden' => (bool) $c->Hidden];
            }

            return (object) ['id' => (string) $r->Id, 'post_id' => (string) $r->PostId, 'comment_id' => null, 'reason' => $r->Reason, 'created_at' => $r->CreatedAt,
                'author' => $post->EmployerId ? ($employers[$post->EmployerId] ?? 'Employer') : self::PLACEMENT_OFFICE, 'preview' => $preview($post->Body), 'hidden' => (bool) $post->Hidden];
        })->values();

        return view('feed.reports', ['reports' => $rows]);
    }

    public function hide(Request $request, string $id)
    {
        $hidden = $request->boolean('hidden');
        $me = $this->me();
        if ($commentId = (string) $request->input('commentId', '')) {
            $comment = FeedComment::query()->find($commentId);
            abort_unless($comment, 404);
            $comment->update(['Hidden' => $hidden]);
            FeedReport::query()->where('CommentId', $commentId)->where('Resolved', false)->update(['Resolved' => true]);
            WorkflowAudit::record($me->id, $hidden ? 'Feed comment hidden' : 'Feed comment restored', $commentId);
            $message = $hidden ? 'Comment hidden.' : 'Content restored.';
        } else {
            $post = FeedPost::query()->find($id);
            abort_unless($post, 404);
            $post->update(['Hidden' => $hidden, 'HiddenReason' => $hidden ? (trim((string) $request->input('reason', '')) ?: null) : null]);
            FeedReport::query()->where('PostId', $id)->whereNull('CommentId')->where('Resolved', false)->update(['Resolved' => true]);
            WorkflowAudit::record($me->id, $hidden ? 'Feed post hidden' : 'Feed post restored', $id);
            $message = $hidden ? 'Post hidden from the feed.' : 'Content restored.';
        }

        return redirect('/staff/feed')->with('Success', $message);
    }

    public function dismiss(string $id)
    {
        $report = FeedReport::query()->find($id);
        abort_unless($report, 404);
        $report->update(['Resolved' => true]);
        WorkflowAudit::record($this->me()->id, 'Feed report dismissed', $id);

        return redirect('/staff/feed')->with('Success', 'Report dismissed; the content stays visible.');
    }
}
