{{-- Shows the other languages, each in its own script. --}}
@foreach (config('app.locales') as $locale => $language)
    @if ($locale !== app()->getLocale())
        <form method="POST" action="{{ route('language.update', $locale) }}">
            @csrf
            <button type="submit" lang="{{ $locale }}" {{ $attributes->merge(['class' => 'flex min-h-11 items-center gap-2 whitespace-nowrap rounded-lg px-3 text-sm font-medium transition-colors']) }}>
                <x-icon name="globe" class="h-4 w-4" />{{ $language['name'] }}
            </button>
        </form>
    @endif
@endforeach
