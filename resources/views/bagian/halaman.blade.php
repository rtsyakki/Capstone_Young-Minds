@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3 text-sm" aria-label="Halaman">
        <p class="text-tinta-2">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</p>
        <div class="flex gap-2">
            @if ($paginator->onFirstPage())
                <span class="tombol-sekunder tombol-kecil cursor-default opacity-40">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="tombol-sekunder tombol-kecil">Sebelumnya</a>
            @endif
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="tombol-sekunder tombol-kecil">Berikutnya</a>
            @else
                <span class="tombol-sekunder tombol-kecil cursor-default opacity-40">Berikutnya</span>
            @endif
        </div>
    </nav>
@endif
