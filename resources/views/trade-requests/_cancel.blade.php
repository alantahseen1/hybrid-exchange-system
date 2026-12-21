<form
    method="POST"
    action="{{ $cancelUrl }}"
    class="mt-6 border-t border-gray-200 pt-5"
    data-confirm="{{ __('Cancel this trade request?') }}"
    data-confirm-text="{{ __('A cancelled request is closed and cannot be opened again.') }}"
    data-confirm-button="{{ __('Yes, cancel it') }}"
    data-confirm-danger
>
    @csrf
    <x-danger-button>{{ __('Cancel request') }}</x-danger-button>
</form>
