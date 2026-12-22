@props(['status'])

<span @class([
    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold',
    'bg-brand-50 text-brand-800' => $status->value === 'active',
    'bg-gray-100 text-gray-600' => $status->value !== 'active',
])>{{ __(ucwords($status->value)) }}</span>
