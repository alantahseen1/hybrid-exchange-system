@if ($paginator->hasPages())
    <nav class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 px-5 py-4" aria-label="{{ __('Pages') }}">
        <p class="text-sm tabular-nums text-gray-600">{{ __('Showing :from to :to of :total', ['from' => $paginator->firstItem(), 'to' => $paginator->lastItem(), 'total' => $paginator->total()]) }}</p>
        <div class="flex items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondary cursor-not-allowed opacity-50" aria-disabled="true">{{ __('Previous') }}</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-secondary">{{ __('Previous') }}</a>
            @endif
            <span class="px-1 text-sm tabular-nums text-gray-600">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-secondary">{{ __('Next') }}</a>
            @else
                <span class="btn btn-secondary cursor-not-allowed opacity-50" aria-disabled="true">{{ __('Next') }}</span>
            @endif
        </div>
    </nav>
@endif
