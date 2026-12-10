@if ($paginator->hasPages())
    <nav class="pagination small" style="margin-top:12px" aria-label="Pagination">
        @if ($paginator->onFirstPage())<span class="muted">← Previous</span>@else<a class="btn btn-sm btn-ghost" href="{{ $paginator->previousPageUrl() }}" rel="prev">← Previous</a>@endif
        <span class="muted" style="padding:5px 10px">Page {{ $paginator->currentPage() }}</span>
        @if ($paginator->hasMorePages())<a class="btn btn-sm btn-ghost" href="{{ $paginator->nextPageUrl() }}" rel="next">Next →</a>@else<span class="muted">Next →</span>@endif
    </nav>
@endif
