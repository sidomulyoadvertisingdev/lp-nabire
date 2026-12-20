@if ($paginator->hasPages())
    <nav class="actions" aria-label="Navigasi halaman">
        @if ($paginator->previousPageUrl())
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">Sebelumnya</a>
        @endif
        <span>Halaman {{ $paginator->currentPage() }}</span>
        @if ($paginator->nextPageUrl())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya</a>
        @endif
    </nav>
@endif
