<x-app-layout :title="__('Staff')">
    <x-slot name="actions">
        <a href="{{ route('staff.create') }}" class="btn btn-primary"><x-icon name="plus" />{{ __('Add staff') }}</a>
    </x-slot>

    <x-alerts />

    <x-card flush>
        <form method="GET" action="{{ route('staff.index') }}" class="flex flex-wrap gap-3 border-b border-gray-200 p-4">
            <x-text-input name="search" type="search" class="min-w-0 flex-1 basis-60" :value="request('search')" placeholder="{{ __('Search name or email') }}" aria-label="{{ __('Search name or email') }}" />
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
                        <th>{{ __('Email') }}</th>
                        <th>{{ __('Role') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($staff as $member)
                        <tr>
                            <td data-label="{{ __('Name') }}" class="font-medium">{{ $member->full_name }}</td>
                            <td data-label="{{ __('Email') }}" class="break-all">{{ $member->email }}</td>
                            <td data-label="{{ __('Role') }}">{{ __($member->role->name) }}</td>
                            <td data-label="{{ __('Status') }}"><x-account-status :status="$member->status" /></td>
                            <td class="text-end"><a class="link row-link" href="{{ route('staff.edit', $member) }}">{{ __('Edit') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="is-empty py-10 text-center text-gray-500">{{ __('No staff found.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $staff->links() }}
    </x-card>
</x-app-layout>
