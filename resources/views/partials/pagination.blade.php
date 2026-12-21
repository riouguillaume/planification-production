{{-- Pagination simple en français : page courante, liens précédent et suivant. --}}
@if ($paginator->hasPages())
    <nav aria-label="Pagination" class="mt-6 flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-texte-discret">Page {{ $paginator->currentPage() }} sur {{ $paginator->lastPage() }}</p>
        <ul class="flex gap-3">
            @unless ($paginator->onFirstPage())
                <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="bouton bouton-secondaire">Page précédente</a></li>
            @endunless
            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" rel="next" class="bouton bouton-secondaire">Page suivante</a></li>
            @endif
        </ul>
    </nav>
@endif
