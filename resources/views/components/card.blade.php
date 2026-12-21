@props(['title' => null, 'flush' => false])

<section {{ $attributes->merge(['class' => 'card overflow-hidden']) }}>
    @if ($title || isset($actions))
        <div @class(['flex flex-wrap items-center justify-between gap-3 px-5 pt-5', 'pb-4' => $flush])>
            <h2 class="text-base font-semibold text-gray-900">{{ $title }}</h2>
            {{ $actions ?? '' }}
        </div>
    @endif
    @if ($flush)
        {{ $slot }}
    @else
        <div class="p-5">{{ $slot }}</div>
    @endif
</section>
