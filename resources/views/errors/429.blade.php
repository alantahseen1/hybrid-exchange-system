@include('errors._page', [
    'code' => 429,
    'title' => __('Too many tries'),
    'text' => __('Please wait one minute, then try again.'),
])
