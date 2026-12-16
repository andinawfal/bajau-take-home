@if ($paginator->hasPages())
  <nav role="navigation" aria-label="Navigasi halaman" class="mt-5 flex flex-wrap items-center justify-between gap-3 text-body-sm">
    <p class="text-caption text-muted">
      Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
    </p>
    <div class="flex flex-wrap items-center gap-2">
      @if ($paginator->onFirstPage())
        <span class="btn btn-ghost btn-sm opacity-50" aria-disabled="true">Sebelumnya</span>
      @else
        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-ghost btn-sm">Sebelumnya</a>
      @endif
      <span class="px-1 text-caption text-muted">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
      @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-ghost btn-sm">Berikutnya</a>
      @else
        <span class="btn btn-ghost btn-sm opacity-50" aria-disabled="true">Berikutnya</span>
      @endif
    </div>
  </nav>
@endif
