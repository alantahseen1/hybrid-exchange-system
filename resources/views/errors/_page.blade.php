{{-- Uses no database and no login, so it also works when those are the problem. --}}
@php
    $previous = request()->headers->get('referer', '');
    $canGoBack = str_starts_with($previous, url('/').'/') && $previous !== request()->fullUrl();
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('app.locales.'.app()->getLocale().'.dir', 'ltr') }}">
    <head>
        @include('layouts._head')
    </head>
    <body class="flex min-h-screen flex-col bg-gray-50 font-sans text-gray-900 antialiased">
        <header class="bg-brand-900 px-4 py-4 text-white sm:px-8">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-3 text-lg font-semibold">
                <x-application-logo class="h-9 w-9" />{{ __('Hybrid Exchange') }}
            </a>
        </header>
        <main class="mx-auto flex w-full max-w-xl flex-1 flex-col justify-center px-4 py-12">
            <p class="num text-lg font-semibold text-brand-600">{{ $code }}</p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight">{{ $title }}</h1>
            <p class="mt-3 text-gray-600">{{ $text }}</p>
            <div class="mt-8 flex flex-wrap gap-3">
                @if ($canGoBack)
                    <a href="{{ $previous }}" class="btn btn-primary">{{ __('Open the page again') }}</a>
                @endif
                <a href="{{ url('/') }}" class="btn btn-secondary">{{ __('Go to the home page') }}</a>
            </div>
        </main>
    </body>
</html>
