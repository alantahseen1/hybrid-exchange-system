@php
    $chatOpen = in_array($tradeRequest->status->value, ['new', 'price_sent', 'accepted'], true);
    $lastMessageId = $tradeRequest->chatMessages->max('id') ?? 0;
@endphp

<section
    class="card flex flex-col lg:sticky lg:top-6"
    data-chat
    data-viewer="{{ $viewer }}"
    data-status="{{ $tradeRequest->status->value }}"
    data-last-id="{{ $lastMessageId }}"
    data-poll-url="{{ $pollUrl }}"
    data-send-url="{{ $sendUrl }}"
    data-empty-text="{{ __('Message text is required.') }}"
    data-wait-text="{{ __('Too many messages. Please wait one minute.') }}"
    data-failed-text="{{ __('The message could not be sent.') }}"
>
    <h2 class="border-b border-gray-200 p-5 text-base font-semibold text-gray-900">{{ __('Chat') }}</h2>

    <div data-chat-messages class="max-h-[28rem] min-h-40 space-y-3 overflow-y-auto p-5" tabindex="0" role="log" aria-label="{{ __('Chat messages') }}">
        @forelse ($tradeRequest->chatMessages as $message)
            <div
                data-message-id="{{ $message->id }}"
                class="chat-bubble {{ $message->is_price_message ? 'is-price' : ($message->sender_type->value === $viewer ? 'is-own' : 'is-other') }}"
            >
                <div class="chat-meta">
                    <span class="font-medium">{{ $message->sender->full_name }}</span>
                    <x-date-time :value="$message->sent_at" />
                </div>
                <p dir="auto" class="whitespace-pre-wrap break-words text-sm">{{ $message->textFor($tradeRequest) }}</p>
            </div>
        @empty
            <p data-no-messages class="py-8 text-center text-sm text-gray-500">{{ __('No messages yet.') }}</p>
        @endforelse
    </div>

    @if ($chatOpen)
        <form data-chat-form method="POST" class="border-t border-gray-200 p-4">
            @csrf
            <x-input-label for="message_text" :value="__('Message')" class="sr-only" />
            <div class="flex items-end gap-3">
                <textarea
                    id="message_text"
                    name="message_text"
                    rows="1"
                    maxlength="1000"
                    required
                    placeholder="{{ __('Write a message') }}"
                    dir="auto"
                    class="field block w-full min-w-0 resize-none [field-sizing:content] max-h-40"
                ></textarea>
                <x-primary-button>{{ __('Send') }}</x-primary-button>
            </div>
            <p data-chat-error role="alert" class="mt-2 hidden text-sm text-red-700"></p>
        </form>
    @else
        <p class="border-t border-gray-200 p-5 text-sm text-gray-500">{{ __('Chat is read-only because this request is closed.') }}</p>
    @endif
</section>
