@php
    $links = [
        ['route' => 'client.dashboard', 'active' => 'client.dashboard', 'icon' => 'home', 'label' => __('Home')],
        ['route' => 'client.trade-requests.index', 'active' => ['client.trade-requests.index', 'client.trade-requests.show'], 'icon' => 'inbox', 'label' => __('My requests')],
        ['route' => 'client.trade-requests.create', 'active' => 'client.trade-requests.create', 'icon' => 'plus', 'label' => __('New request')],
        ['route' => 'client.transactions.index', 'active' => 'client.transactions.*', 'icon' => 'wallet', 'label' => __('Balances')],
    ];
@endphp

<div class="bg-brand-900 text-white">
    <div class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-4 px-4 sm:px-6">
        <a href="{{ route('client.dashboard') }}" class="flex items-center gap-2.5 whitespace-nowrap font-semibold">
            <x-application-logo class="h-8 w-8" />{{ __('Hybrid Exchange') }}
        </a>

        <nav class="hidden gap-1 md:flex" aria-label="{{ __('Main') }}">
            @foreach ($links as $link)
                <a
                    href="{{ route($link['route']) }}"
                    @if (request()->routeIs($link['active'])) aria-current="page" @endif
                    @class([
                        'flex min-h-11 items-center whitespace-nowrap rounded-lg px-3 text-sm font-medium transition-colors',
                        'bg-brand-800 text-white' => request()->routeIs($link['active']),
                        'text-brand-100 hover:bg-brand-800/60 hover:text-white' => ! request()->routeIs($link['active']),
                    ])
                >{{ $link['label'] }}@if ($link['icon'] === 'inbox')<span data-notifications-badge class="num rounded-full bg-gold-300 px-1 text-center text-xs font-semibold leading-5 text-brand-950 empty:hidden ms-2 min-w-5"></span>@endif</a>
            @endforeach
        </nav>

        <div class="flex min-w-0 items-center gap-2">
            <span class="hidden truncate text-sm text-brand-100 lg:block">{{ Auth::guard('client')->user()->full_name }}</span>
            <x-language-switch class="text-brand-100 hover:bg-brand-800 hover:text-white" />
            <form method="POST" action="{{ route('client.logout') }}">
                @csrf
                <button type="submit" class="flex min-h-11 items-center gap-2 whitespace-nowrap rounded-lg px-3 text-sm font-medium text-brand-100 transition-colors hover:bg-brand-800 hover:text-white">
                    <x-icon name="logout" class="h-4 w-4" /><span class="max-sm:sr-only">{{ __('Log out') }}</span>
                </button>
            </form>
        </div>
    </div>
</div>

<nav class="fixed inset-x-0 bottom-0 z-30 border-t border-gray-200 bg-white pb-[env(safe-area-inset-bottom)] md:hidden" aria-label="{{ __('Main, bottom') }}">
    <div class="grid grid-cols-4">
        @foreach ($links as $link)
            <a
                href="{{ route($link['route']) }}"
                @if (request()->routeIs($link['active'])) aria-current="page" @endif
                @class([
                    'flex min-h-16 flex-col items-center justify-center gap-1 text-xs font-medium',
                    'text-brand-700' => request()->routeIs($link['active']),
                    'text-gray-500' => ! request()->routeIs($link['active']),
                ])
            >
                <span class="relative"><x-icon :name="$link['icon']" />@if ($link['icon'] === 'inbox')<span data-notifications-badge class="num rounded-full bg-gold-300 px-1 text-center text-xs font-semibold leading-5 text-brand-950 empty:hidden absolute -end-3 -top-2 min-w-5"></span>@endif</span>{{ $link['label'] }}
            </a>
        @endforeach
    </div>
</nav>
