@props(['value', 'format' => 'Y-m-d H:i'])

<time dir="ltr" class="whitespace-nowrap">{{ \App\Support\LocalTime::format($value, $format) }}</time>
