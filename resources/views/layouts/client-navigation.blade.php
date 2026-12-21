<nav class="border-b border-gray-100 bg-white">
    <div class="mx-auto flex min-h-16 max-w-7xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3 sm:px-6 lg:px-8">
        <a href="{{ route('client.dashboard') }}" class="font-semibold text-gray-800">
            {{ __('Client dashboard') }}
        </a>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
            <a href="{{ route('client.trade-requests.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                {{ __('My requests') }}
            </a>
            <a href="{{ route('client.trade-requests.create') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                {{ __('New request') }}
            </a>
            <a href="{{ route('client.transactions.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                {{ __('Balances and transactions') }}
            </a>
            <span class="text-sm text-gray-600">{{ Auth::guard('client')->user()->full_name }}</span>
            <form method="POST" action="{{ route('client.logout') }}">
                @csrf
                <button type="submit" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                    {{ __('Log out') }}
                </button>
            </form>
        </div>
    </div>
</nav>
