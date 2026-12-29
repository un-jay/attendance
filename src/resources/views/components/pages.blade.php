@if ($paginator->hasPages())
    <nav class="pager is-bottom" aria-label="ページ">
        @if ($paginator->previousPageUrl())<a href="{{ $paginator->previousPageUrl() }}" rel="prev">前へ</a>@endif
        <span>{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if ($paginator->nextPageUrl())<a href="{{ $paginator->nextPageUrl() }}" rel="next">次へ</a>@endif
    </nav>
@endif
