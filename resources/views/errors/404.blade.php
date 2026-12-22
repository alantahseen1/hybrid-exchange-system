@include('errors._page', [
    'code' => 404,
    'title' => __('Page not found'),
    'text' => __('The address is wrong, or the page does not exist.'),
])
