<x-app-layout :title="__('Trade requests')">
    <x-alerts />

    <x-card flush>
        <form method="GET" action="{{ route('trade-requests.index') }}" class="flex flex-wrap gap-3 border-b border-gray-200 p-4">
            <x-text-input name="search" type="search" class="min-w-0 flex-1 basis-60" :value="request('search')" placeholder="{{ __('Search client name') }}" aria-label="{{ __('Search client name') }}" />
            <select name="status" class="field" aria-label="{{ __('Status') }}">
                <option value="">{{ __('All statuses') }}</option>
                @foreach (\App\Enums\TradeRequestStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ __(ucwords(str_replace('_', ' ', $status->value))) }}</option>
                @endforeach
            </select>
            <x-secondary-button type="submit">{{ __('Search') }}</x-secondary-button>
        </form>

        @include('trade-requests._table', ['showRoute' => 'trade-requests.show', 'showClient' => true])
    </x-card>
</x-app-layout>
