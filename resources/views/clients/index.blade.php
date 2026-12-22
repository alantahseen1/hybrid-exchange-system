<x-app-layout :title="__('Clients')">
    <x-slot name="actions">
        <a href="{{ route('clients.create') }}" class="btn btn-primary"><x-icon name="plus" />{{ __('Add client') }}</a>
    </x-slot>

    <x-alerts />

    <x-card flush>
        <form method="GET" action="{{ route('clients.index') }}" class="flex flex-wrap gap-3 border-b border-gray-200 p-4">
            <x-text-input name="search" type="search" class="min-w-0 flex-1 basis-60" :value="request('search')" placeholder="{{ __('Search name, phone, or email') }}" aria-label="{{ __('Search name, phone, or email') }}" />
            <select name="status" class="field" aria-label="{{ __('Status') }}">
                <option value="">{{ __('All statuses') }}</option>
                <option value="active" @selected(request('status') === 'active')>{{ __('Active') }}</option>
                <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Inactive') }}</option>
            </select>
            <x-secondary-button type="submit">{{ __('Search') }}</x-secondary-button>
        </form>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Phone') }}</th>
                        <th>{{ __('Email') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($clients as $client)
                        <tr>
                            <td data-label="{{ __('Name') }}"><a class="link row-link" href="{{ route('clients.show', $client) }}">{{ $client->full_name }}</a></td>
                            <td data-label="{{ __('Phone') }}" class="tabular-nums">{{ $client->phone }}</td>
                            <td data-label="{{ __('Email') }}" class="break-all">{{ $client->email }}</td>
                            <td data-label="{{ __('Status') }}"><x-account-status :status="$client->status" /></td>
                            <td class="text-right"><a class="link" href="{{ route('clients.edit', $client) }}">{{ __('Edit') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="is-empty py-10 text-center text-gray-500">{{ __('No clients found.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $clients->links() }}
    </x-card>
</x-app-layout>
