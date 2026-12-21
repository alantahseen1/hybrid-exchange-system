<header class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        @if (filled($back ?? null))
            <a href="{{ $back }}" class="mb-2 inline-flex min-h-6 items-center gap-1.5 text-sm font-medium text-gray-600 hover:text-gray-900">
                <x-icon name="back" class="h-4 w-4" />{{ __('Back') }}
            </a>
        @endif
        <h1 class="break-words text-2xl font-semibold tracking-tight text-gray-900 sm:text-3xl">{{ $title }}</h1>
    </div>
    @if (filled($actions ?? null))
        <div class="flex flex-wrap gap-3">{{ $actions }}</div>
    @endif
</header>
