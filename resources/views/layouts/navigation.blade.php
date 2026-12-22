@php
    $user = Auth::guard('web')->user();
@endphp

<div x-data="{ open: false }" x-on:keydown.escape.window="open = false">
    <div class="sticky top-0 z-30 flex h-14 items-center justify-between bg-brand-900 px-4 text-white lg:hidden">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 font-semibold">
            <x-application-logo class="h-8 w-8" />{{ __('Hybrid Exchange') }}
        </a>
        <button type="button" class="-me-2 flex h-11 w-11 items-center justify-center rounded-lg hover:bg-brand-800" x-on:click="open = true" x-bind:aria-expanded="open" aria-controls="staff-menu" aria-label="{{ __('Open menu') }}">
            <span class="relative"><x-icon name="menu" /><span data-notifications-badge class="num absolute -end-3 -top-3 min-w-5 rounded-full bg-gold-300 px-1 text-center text-xs font-semibold leading-5 text-brand-950 empty:hidden"></span></span>
        </button>
    </div>

    <div x-show="open" x-cloak x-transition.opacity x-on:click="open = false" class="fixed inset-0 z-40 bg-brand-950/60 lg:hidden"></div>

    <aside
        id="staff-menu"
        class="invisible fixed inset-y-0 start-0 z-50 flex w-72 ltr:-translate-x-full rtl:translate-x-full flex-col overflow-y-auto bg-brand-900 p-4 transition-all lg:visible lg:w-60 lg:!translate-x-0"
        x-bind:class="{ '!visible !translate-x-0': open }"
    >
        <div class="mb-6 flex items-center justify-between">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 whitespace-nowrap px-1 py-1 font-semibold text-white">
                <x-application-logo class="h-9 w-9" />{{ __('Hybrid Exchange') }}
            </a>
            <button type="button" class="flex h-11 w-11 items-center justify-center rounded-lg text-white hover:bg-brand-800 lg:hidden" x-on:click="open = false" aria-label="{{ __('Close menu') }}">
                <x-icon name="close" />
            </button>
        </div>

        <nav class="space-y-1" aria-label="{{ __('Main') }}">
            <x-nav-link icon="home" :href="route('dashboard')" :active="request()->routeIs('dashboard')">{{ __('Dashboard') }}</x-nav-link>
            <x-nav-link icon="inbox" :href="route('trade-requests.index')" :active="request()->routeIs('trade-requests.*')">{{ __('Trade requests') }}<span data-notifications-badge class="num ms-auto min-w-6 rounded-full bg-gold-300 px-2 text-center text-xs font-semibold leading-6 text-brand-950 empty:hidden"></span></x-nav-link>
            <x-nav-link icon="exchange" :href="route('transactions.index')" :active="request()->routeIs('transactions.*')">{{ __('Transactions') }}</x-nav-link>
            <x-nav-link icon="tag" :href="route('office-prices.index')" :active="request()->routeIs('office-prices.*')">{{ __('Office prices') }}</x-nav-link>
            <x-nav-link icon="users" :href="route('clients.index')" :active="request()->routeIs('clients.*')">{{ __('Clients') }}</x-nav-link>
            @if ($user->role->name === 'Office Owner')
                <x-nav-link icon="shield" :href="route('staff.index')" :active="request()->routeIs('staff.*')">{{ __('Staff') }}</x-nav-link>
                <x-nav-link icon="list" :href="route('audit-logs.index')" :active="request()->routeIs('audit-logs.*')">{{ __('Audit log') }}</x-nav-link>
            @endif
        </nav>

        <div class="mt-auto border-t border-brand-800 pt-4">
            <div class="mb-2 px-3">
                <p class="truncate text-sm font-medium text-white">{{ $user->full_name }}</p>
                <p class="text-xs text-brand-200">{{ __($user->role->name) }}</p>
            </div>
            <x-nav-link icon="user" :href="route('profile.edit')" :active="request()->routeIs('profile.*')">{{ __('Profile') }}</x-nav-link>
            <x-language-switch class="w-full !gap-3 text-brand-100 hover:bg-brand-800/60 hover:text-white [&>svg]:h-5 [&>svg]:w-5 [&>svg]:text-brand-300" />
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex min-h-11 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium text-brand-100 transition-colors hover:bg-brand-800/60 hover:text-white">
                    <x-icon name="logout" class="text-brand-300" />{{ __('Log out') }}
                </button>
            </form>
        </div>
    </aside>
</div>
