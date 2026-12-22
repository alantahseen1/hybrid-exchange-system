<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('app.locales.'.app()->getLocale().'.dir', 'ltr') }}">
    <head>
        @include('layouts._head')
    </head>
    <body class="bg-white font-sans text-gray-900 antialiased">
        <div class="min-h-screen lg:grid lg:grid-cols-2">
            <div class="flex flex-col justify-between bg-brand-900 p-6 text-white sm:p-10 lg:p-14">
                <div class="flex items-center justify-between gap-4">
                    <a href="/" class="flex items-center gap-3 text-lg font-semibold">
                        <x-application-logo class="h-10 w-10" />{{ __('Hybrid Exchange') }}
                    </a>
                    <x-language-switch class="text-brand-100 hover:bg-brand-800 hover:text-white" />
                </div>
                <p class="hidden max-w-md text-4xl font-semibold leading-tight tracking-tight lg:block">{{ __('Currency, gold and silver, at a price both sides agree to.') }}</p>
                <p class="hidden max-w-md text-sm text-brand-200 lg:block">{{ __('The office checks the real bazaar price. The client accepts or rejects it before anything is traded.') }}</p>
            </div>

            <main class="flex items-center justify-center px-4 py-10 sm:px-10">
                <div class="w-full max-w-sm">
                    @if ($title)
                        <h1 class="mb-8 text-3xl font-semibold tracking-tight">{{ $title }}</h1>
                    @endif
                    {{ $slot }}
                </div>
            </main>
        </div>
    </body>
</html>
