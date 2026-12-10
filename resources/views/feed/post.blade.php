@php $returnUrl = request()->getRequestUri(); $canFollow = $post->employer_id && ! $post->mine; @endphp
<article class="post card" id="post-{{ $post->id }}" aria-labelledby="post-author-{{ $post->id }}">
    <header class="post-head">
        <span class="job-logo {{ $post->office ? 'office' : '' }}" aria-hidden="true">{{ $post->office ? 'WCC' : \App\Support\Labels::initials($post->author) }}</span>
        <div class="post-author">
            @if ($post->employer_id)
                <a id="post-author-{{ $post->id }}" href="/feed?company={{ $post->employer_id }}">{{ $post->author }}</a>
                <span class="post-badge">✓ Verified employer</span>
            @else
                <strong id="post-author-{{ $post->id }}">{{ $post->author }}</strong>
                <span class="post-badge office">Official</span>
            @endif
            <span class="post-sub">{{ $post->industry ? $post->industry.' · ' : '' }}<time datetime="{{ $post->created_at?->toIso8601String() }}" title="{{ \App\Support\Labels::exact($post->created_at) }}">{{ \App\Support\Labels::ago($post->created_at) }}</time></span>
        </div>
        @if ($canFollow)
            <form method="post" action="/feed/follow/{{ $post->employer_id }}" class="post-follow">@csrf<input type="hidden" name="returnUrl" value="{{ $returnUrl }}">
                <button class="button {{ $post->following ? 'outline' : 'outline follow' }}" aria-pressed="{{ $post->following ? 'true' : 'false' }}">{{ $post->following ? '✓ Following' : '+ Follow' }}</button>
            </form>
        @endif
        <details class="post-menu">
            <summary aria-label="More actions for this post">⋯</summary>
            <div class="post-menu-panel">
                @if ($post->mine)
                    <form method="post" action="/feed/{{ $post->id }}/delete">@csrf<input type="hidden" name="returnUrl" value="{{ $returnUrl }}">
                        <button class="button outline" data-confirm-action="Delete this post? Its likes and comments are deleted too.">Delete post</button>
                    </form>
                @else
                    @include('feed.report-form', ['postId' => $post->id, 'commentId' => null])
                @endif
            </div>
        </details>
    </header>

    <p class="post-body preserve-lines">{{ $post->body }}</p>

    @if ($post->job)
        <a class="post-job" href="/jobs/{{ $post->job->id }}">
            <span class="post-job-label">Vacancy</span>
            <strong>{{ $post->job->title }}</strong>
            <span>{{ $post->job->location }} · {{ $post->job->typeLabel() }}</span>
            <span class="post-job-cta">View job →</span>
        </a>
    @endif

    <p class="post-stats">
        <span data-like-count="{{ $post->id }}">{{ $post->likes }} {{ $post->likes === 1 ? 'like' : 'likes' }}</span>
        <span>{{ $post->comment_count }} {{ $post->comment_count === 1 ? 'comment' : 'comments' }}</span>
    </p>
    <div class="post-actions">
        <form method="post" action="/feed/{{ $post->id }}/like" data-like-form>@csrf<input type="hidden" name="returnUrl" value="{{ $returnUrl }}">
            <button type="submit" class="post-action" aria-pressed="{{ $post->liked ? 'true' : 'false' }}">{{ jm_icon('like') }}<span>{{ $post->liked ? 'Liked' : 'Like' }}</span></button>
        </form>
        <label class="post-action" for="comment-{{ $post->id }}">{{ jm_icon('comment') }}<span>Comment</span></label>
    </div>

    <section class="post-comments" aria-label="Comments">
        @if ($post->comment_count > $post->comments->count())<p class="post-sub">Showing the latest {{ $post->comments->count() }} of {{ $post->comment_count }} comments.</p>@endif
        @foreach ($post->comments as $comment)
            <div class="comment">
                <span class="comment-avatar" aria-hidden="true">{{ \App\Support\Labels::initials($comment->author) }}</span>
                <div class="comment-bubble">
                    <p class="comment-head"><strong>{{ $comment->author }}</strong> <time datetime="{{ $comment->created_at?->toIso8601String() }}" title="{{ \App\Support\Labels::exact($comment->created_at) }}">{{ \App\Support\Labels::ago($comment->created_at) }}</time></p>
                    <p class="preserve-lines">{{ $comment->body }}</p>
                </div>
                <details class="post-menu">
                    <summary aria-label="More actions for this comment">⋯</summary>
                    <div class="post-menu-panel">
                        @if ($comment->mine)
                            <form method="post" action="/feed/comments/{{ $comment->id }}/delete">@csrf<input type="hidden" name="postId" value="{{ $post->id }}"><input type="hidden" name="returnUrl" value="{{ $returnUrl }}">
                                <button class="button outline" data-confirm-action="Delete this comment?">Delete comment</button>
                            </form>
                        @else
                            @include('feed.report-form', ['postId' => $post->id, 'commentId' => $comment->id])
                        @endif
                    </div>
                </details>
            </div>
        @endforeach
        <form method="post" action="/feed/{{ $post->id }}/comments" class="comment-form">@csrf<input type="hidden" name="returnUrl" value="{{ $returnUrl }}">
            <label class="sr-only" for="comment-{{ $post->id }}">Add a comment</label>
            <textarea id="comment-{{ $post->id }}" name="body" rows="1" maxlength="1000" required placeholder="Add a comment…"></textarea>
            <button class="button outline">Post</button>
        </form>
    </section>
</article>
