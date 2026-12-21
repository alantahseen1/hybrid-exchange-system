<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts._head')
    </head>
    <body class="bg-gray-50 font-sans text-gray-900 antialiased">
        <div class="lg:pl-60">
            @include('layouts.navigation')

            <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8 lg:py-10">
                @include('layouts._page-header')
                <div class="space-y-6">{{ $slot }}</div>
            </main>
        </div>

        @include('layouts._confirm-dialog')
    </body>
</html>
