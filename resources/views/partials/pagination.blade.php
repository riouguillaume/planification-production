{{-- Pagination minimale en français : habillée au lot 8. --}}
@if ($paginator->hasPages())
    <nav aria-label="Pagination">
        <p>Page {{ $paginator->currentPage() }} sur {{ $paginator->lastPage() }}</p>
        <ul>
            @unless ($paginator->onFirstPage())
                <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev">Page précédente</a></li>
            @endunless
            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" rel="next">Page suivante</a></li>
            @endif
        </ul>
    </nav>
@endif
