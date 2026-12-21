@php
    $status = $tradeRequest->status->value;
    $isClosed = in_array($status, ['rejected', 'cancelled'], true);
    $steps = [
        __('Request sent') => true,
        __('Price sent') => $tradeRequest->price_sent_at !== null,
        __('Client answer') => $tradeRequest->decision_at !== null || in_array($status, ['accepted', 'completed'], true),
        __('Completed') => $status === 'completed',
    ];
@endphp

@unless ($isClosed)
    <ol class="grid grid-cols-4 gap-2" aria-label="{{ __('Progress') }}">
        @foreach ($steps as $label => $done)
            <li>
                <span @class(['block h-1.5 rounded-full', 'bg-brand-600' => $done, 'bg-gray-200' => ! $done])></span>
                <span @class(['mt-2 block text-xs sm:text-sm', 'font-medium text-gray-900' => $done, 'text-gray-500' => ! $done])>
                    {{ $label }}<span class="sr-only">{{ $done ? __('(done)') : __('(not yet)') }}</span>
                </span>
            </li>
        @endforeach
    </ol>
@endunless
