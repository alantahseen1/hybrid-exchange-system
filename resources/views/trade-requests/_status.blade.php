@php
    $statusName = ucwords(str_replace('_', ' ', $status->value));
    $statusClasses = match ($status->value) {
        'new' => 'bg-blue-100 text-blue-800',
        'price_sent' => 'bg-yellow-100 text-yellow-800',
        'accepted' => 'bg-indigo-100 text-indigo-800',
        'rejected' => 'bg-red-100 text-red-800',
        'cancelled' => 'bg-gray-100 text-gray-800',
        'completed' => 'bg-green-100 text-green-800',
    };
@endphp

<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses }}">
    {{ $statusName }}
</span>
