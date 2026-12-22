<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ config('app.locales.'.app()->getLocale().'.dir', 'ltr') }}">
    <head>
        @include('layouts._head', ['title' => trim($__env->yieldContent('title'))])
    </head>
    <body class="bg-gray-50 font-sans text-gray-900 antialiased">
        @include('layouts.client-navigation')

        <main class="mx-auto max-w-5xl px-4 pb-28 pt-6 sm:px-6 md:pb-12 md:pt-10">
            <x-notifications for-client />
            <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div class="min-w-0">
                    @hasSection('back')
                        <a href="@yield('back')" class="mb-2 inline-flex min-h-6 items-center gap-1.5 text-sm font-medium text-gray-600 hover:text-gray-900">
                            <x-icon name="back" class="h-4 w-4" />{{ __('Back') }}
                        </a>
                    @endif
                    <h1 class="break-words text-2xl font-semibold tracking-tight text-gray-900 sm:text-3xl">@yield('title')</h1>
                </div>
                @yield('actions')
            </header>

            <div class="space-y-6">
                @yield('content')
            </div>
        </main>

        @include('layouts._confirm-dialog')
    </body>
</html>
