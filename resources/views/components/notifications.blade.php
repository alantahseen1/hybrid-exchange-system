{{-- notifications.js fills in the rows, asks for news, and remembers what was seen. --}}
<section
    hidden
    data-notifications="{{ json_encode($feed) }}"
    data-url="{{ $url }}"
    data-account="{{ $account }}"
    data-more="{{ __('and :count more') }}"
    @if ($stays) data-stays @endif
    @if ($openRequest) data-open-request="{{ $openRequest }}" @endif
    @if ($listsRequests) data-lists-requests @endif
    {{-- A client page that nobody uses must not keep the login open. The office screen may stay open all day. --}}
    @if ($forClient) data-idle-minutes="30" @endif
    role="status"
    @class([
        'overflow-hidden rounded-xl border border-gold-300 bg-gold-50 text-gray-900',
        'mb-6' => $stays,
        'fixed inset-x-4 z-40 shadow-xl sm:start-auto sm:end-6 sm:w-96 md:bottom-6' => ! $stays,
        'bottom-20' => ! $stays && $forClient,
        'bottom-4' => ! $stays && ! $forClient,
    ])
>
    <div class="flex min-h-12 items-center gap-3 ps-4">
        <x-icon name="alert" class="text-gold-700" />
        <p class="flex-1 font-semibold">{{ __('Notifications') }}</p>
        @unless ($stays)
            <button type="button" data-notifications-close class="flex h-12 w-12 items-center justify-center hover:bg-gold-100" aria-label="{{ __('Close') }}"><x-icon name="close" /></button>
        @endunless
    </div>
    <div data-notifications-rows class="max-h-96 overflow-y-auto"></div>
    <p hidden data-notifications-more class="border-t border-gold-200 px-4 py-2 text-sm text-gray-600"></p>

    <template>
        <a class="block border-t border-gold-200 px-4 py-3 hover:bg-gold-100">
            <span class="flex flex-wrap items-baseline justify-between gap-x-3">
                <span data-title class="font-medium text-brand-700"></span>
                <time data-time dir="ltr" class="whitespace-nowrap text-xs text-gray-600"></time>
            </span>
            <span class="mt-0.5 block break-words text-sm font-medium"><bdi data-name></bdi></span>
            <span class="block break-words text-sm text-gray-700"><bdi data-text></bdi></span>
        </a>
    </template>
</section>

<p hidden data-notifications-stopped role="alert" class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
    {{ __('This page can no longer check for news. Open it again.') }}
    <a href="{{ request()->fullUrl() }}" class="font-semibold underline">{{ __('Open the page again') }}</a>
</p>
