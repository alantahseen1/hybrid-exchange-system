<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ __('Clients') }}</h2>
            <a href="{{ route('clients.create') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">{{ __('Add client') }}</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
            @endif

            <form method="GET" action="{{ route('clients.index') }}" class="flex flex-wrap gap-3 rounded-lg bg-white p-4 shadow-sm">
                <x-text-input name="search" type="search" :value="request('search')" placeholder="{{ __('Search name, phone, or email') }}" />
                <select name="status" class="rounded-md border-gray-300 shadow-sm">
                    <option value="">{{ __('All statuses') }}</option>
                    <option value="active" @selected(request('status') === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Inactive') }}</option>
                </select>
                <x-primary-button>{{ __('Search') }}</x-primary-button>
            </form>

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Name') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Phone') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Email') }}</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">{{ __('Status') }}</th>
                                <th class="px-6 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($clients as $client)
                                <tr>
                                    <td class="px-6 py-4"><a class="text-indigo-600 hover:text-indigo-900" href="{{ route('clients.show', $client) }}">{{ $client->full_name }}</a></td>
                                    <td class="px-6 py-4">{{ $client->phone }}</td>
                                    <td class="px-6 py-4">{{ $client->email }}</td>
                                    <td class="px-6 py-4">{{ $client->status->value }}</td>
                                    <td class="px-6 py-4 text-right"><a class="text-indigo-600 hover:text-indigo-900" href="{{ route('clients.edit', $client) }}">{{ __('Edit') }}</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-6 text-center text-gray-500">{{ __('No clients found.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4">{{ $clients->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
