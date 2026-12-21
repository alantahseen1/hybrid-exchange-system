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
                    <time>{{ $message->sent_at->format('Y-m-d H:i') }}</time>
                </div>
                <p class="whitespace-pre-wrap break-words text-sm">{{ $message->message_text }}</p>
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

<script>
    (() => {
        const root = document.querySelector('[data-chat]');
        if (!root) {
            return;
        }

        const messagesContainer = root.querySelector('[data-chat-messages]');
        const form = root.querySelector('[data-chat-form]');
        const errorElement = root.querySelector('[data-chat-error]');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        let lastId = Number(root.dataset.lastId || 0);

        const scrollToEnd = () => {
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        };
        scrollToEnd();

        const appendMessage = (message) => {
            if (messagesContainer.querySelector('[data-message-id="' + Number(message.id) + '"]')) {
                return;
            }

            root.querySelector('[data-no-messages]')?.remove();

            const item = document.createElement('div');
            item.dataset.messageId = String(message.id);
            item.className = 'chat-bubble ' + (message.is_price_message
                ? 'is-price'
                : message.sender_type === root.dataset.viewer ? 'is-own' : 'is-other');

            const meta = document.createElement('div');
            meta.className = 'chat-meta';

            const sender = document.createElement('span');
            sender.className = 'font-medium';
            sender.textContent = message.sender_name;

            const time = document.createElement('time');
            time.textContent = message.sent_at.slice(0, 16).replace('T', ' ');

            const text = document.createElement('p');
            text.className = 'whitespace-pre-wrap break-words text-sm';
            text.textContent = message.message_text;

            meta.append(sender, time);
            item.append(meta, text);
            messagesContainer.append(item);
            scrollToEnd();
            lastId = Math.max(lastId, Number(message.id));
            root.dataset.lastId = String(lastId);
        };

        const poll = async () => {
            if (document.visibilityState !== 'visible') {
                return;
            }

            const separator = root.dataset.pollUrl.includes('?') ? '&' : '?';
            const response = await fetch(
                root.dataset.pollUrl + separator + 'after_id=' + lastId,
                { headers: { Accept: 'application/json' }, credentials: 'same-origin' },
            );

            if (!response.ok) {
                return;
            }

            const data = await response.json();
            if (data.status !== root.dataset.status) {
                window.location.reload();
                return;
            }

            data.messages.forEach(appendMessage);
        };

        form?.addEventListener('submit', async (event) => {
            event.preventDefault();
            errorElement.classList.add('hidden');

            const messageText = form.elements.message_text.value.trim();
            if (!messageText) {
                errorElement.textContent = 'Message text is required.';
                errorElement.classList.remove('hidden');
                return;
            }

            const response = await fetch(root.dataset.sendUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ message_text: messageText }),
            });

            if (!response.ok) {
                const data = await response.json();
                errorElement.textContent = data.errors?.message_text?.[0]
                    ?? data.message
                    ?? 'The message could not be sent.';
                errorElement.classList.remove('hidden');
                return;
            }

            const data = await response.json();
            appendMessage(data.message);
            form.reset();
        });

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                poll();
            }
        });

        window.setInterval(poll, 5000);
    })();
</script>
