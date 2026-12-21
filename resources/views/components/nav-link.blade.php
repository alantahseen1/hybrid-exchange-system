@props(['active' => false, 'icon'])

<a @if ($active) aria-current="page" @endif {{ $attributes->class([
    'flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors',
    'bg-brand-800 text-white' => $active,
    'text-brand-100 hover:bg-brand-800/60 hover:text-white' => ! $active,
]) }}>
    <x-icon :name="$icon" @class(['text-gold-300' => $active, 'text-brand-300' => ! $active]) />
    {{ $slot }}
</a>
