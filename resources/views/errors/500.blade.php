@include('errors._page', [
    'code' => 500,
    'title' => __('Something went wrong'),
    'text' => __('The problem is on our side. Please check whether your last step was saved before you repeat it.'),
])
