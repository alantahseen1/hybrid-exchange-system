<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('app.locales.'.app()->getLocale().'.dir', 'ltr') }}">
    <head>
        @include('layouts._head')
    </head>
    <body class="bg-brand-900 font-sans text-white antialiased">
        <div class="mx-auto flex min-h-screen max-w-6xl flex-col px-4 sm:px-8">
            <header class="flex flex-wrap items-center justify-between gap-4 py-6">
                <span class="flex items-center gap-3 text-lg font-semibold">
                    <x-application-logo class="h-10 w-10" />{{ __('Hybrid Exchange') }}
                </span>
                <div class="flex items-center gap-1">
                    <x-language-switch class="text-brand-100 hover:bg-brand-800 hover:text-white" />
                    <a href="{{ route('login') }}" class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-brand-100 hover:bg-brand-800 hover:text-white">{{ __('Staff login') }}</a>
                </div>
            </header>

            <main class="grid flex-1 items-center gap-10 py-8 lg:grid-cols-[1.1fr_1fr] lg:gap-16 lg:py-12">
                <div>
                    <h1 class="max-w-xl text-4xl font-semibold leading-[1.1] tracking-tight sm:text-5xl">{{ __('Exchange currency, gold and silver at a price you agree to.') }}</h1>
                    <p class="mt-5 max-w-lg text-lg text-brand-100">{{ __('Send a request, get the real bazaar price from the office in the chat, then accept or reject it. Nothing is traded until you accept.') }}</p>
                    <a href="{{ route('client.login') }}" class="btn mt-8 min-h-12 bg-gold-300 px-6 text-base text-brand-950 hover:bg-gold-200">
                        {{ __('Client login') }}<x-icon name="next" />
                    </a>
                </div>

                <x-reference-prices />
            </main>
        </div>
    </body>
</html>
