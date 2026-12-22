@php
    $steps = [
        ['status' => 'new', 'label' => __('Waiting for a price')],
        ['status' => 'price_sent', 'label' => __('Waiting for the client')],
        ['status' => 'accepted', 'label' => __('Ready to complete')],
    ];
@endphp

<x-app-layout :title="__('Welcome, :full_name', ['full_name' => $staff->full_name])">
    <x-slot name="actions">
        <a href="{{ route('transactions.walk-in.create') }}" class="btn btn-primary"><x-icon name="plus" />{{ __('New walk-in trade') }}</a>
    </x-slot>

    <x-card :title="__('Open trade requests')" flush>
        <div class="grid divide-y divide-gray-200 border-t border-gray-200 sm:grid-cols-3 sm:divide-x sm:divide-y-0 rtl:divide-x-reverse">
            @foreach ($steps as $step)
                @php
                    $count = (int) ($openRequests[$step['status']] ?? 0);
                @endphp
                <a href="{{ route('trade-requests.index', ['status' => $step['status']]) }}" class="flex items-center justify-between gap-4 p-5 transition-colors hover:bg-gray-50 sm:block">
                    <span class="text-sm text-gray-600">{{ $step['label'] }}</span>
                    <span @if ($step['status'] === 'new') data-new-requests-total @endif @class(['block text-3xl font-semibold tabular-nums sm:mt-1', 'text-brand-700' => $count > 0, 'text-gray-400' => $count === 0])>{{ $count }}</span>
                </a>
            @endforeach
        </div>
    </x-card>

    <x-reference-prices />
</x-app-layout>
