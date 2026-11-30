<nav class="as-management-pagination" aria-label="Páginas de participantes">
    @if ($paginator->isEmpty())
        <p>Nenhum participante nesta página.</p>
    @else
        <p>Mostrando {{ $paginator->firstItem() }}@if ($paginator->firstItem() !== $paginator->lastItem())–{{ $paginator->lastItem() }}@endif de {{ $paginator->total() }} participantes</p>
    @endif
    <div>
        @if ($paginator->onFirstPage())
            <span class="as-management-page-unavailable" aria-hidden="true">‹</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Página anterior">‹</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span>{{ $element }}</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span aria-current="page" aria-label="Página {{ $page }}">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="Página {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Próxima página">›</a>
        @else
            <span class="as-management-page-unavailable" aria-hidden="true">›</span>
        @endif
    </div>
</nav>
