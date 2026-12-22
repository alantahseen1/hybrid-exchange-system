@props(['value', 'format' => 'Y-m-d H:i'])

<time dir="ltr" class="whitespace-nowrap">{{ $value->format($format) }}</time>
