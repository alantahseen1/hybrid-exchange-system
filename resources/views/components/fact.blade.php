@props(['label'])

<div {{ $attributes }}>
    <dt class="text-sm text-gray-500">{{ $label }}</dt>
    <dd class="mt-0.5 break-words font-medium tabular-nums text-gray-900">{{ $slot }}</dd>
</div>
