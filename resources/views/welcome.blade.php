<x-guest-layout>
    <div class="space-y-6 text-center">
        <h1 class="text-xl font-semibold text-gray-900">
            {{ __('Hybrid Currency Exchange') }}
        </h1>

        <p class="text-sm text-gray-600">
            {{ __('Choose how you would like to sign in.') }}
        </p>

        <div class="flex flex-col gap-3">
            <a href="{{ route('login') }}" class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                {{ __('Staff login') }}
            </a>
            <a href="{{ route('client.login') }}" class="inline-flex items-center justify-center rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                {{ __('Client login') }}
            </a>
        </div>

        <div class="pt-4 text-left">
            <x-reference-prices />
        </div>
    </div>
</x-guest-layout>
