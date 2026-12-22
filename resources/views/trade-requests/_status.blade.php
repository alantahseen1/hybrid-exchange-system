@php
    $statusClasses = match ($status->value) {
        'new' => 'bg-sky-100 text-sky-800',
        'price_sent' => 'bg-gold-100 text-gold-800',
        'accepted' => 'bg-brand-100 text-brand-800',
        'rejected' => 'bg-red-50 text-red-800',
        'cancelled' => 'bg-gray-100 text-gray-600',
        'completed' => 'bg-brand-700 text-white',
    };
@endphp

<span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses }}">{{ __(ucwords(str_replace('_', ' ', $status->value))) }}</span>
