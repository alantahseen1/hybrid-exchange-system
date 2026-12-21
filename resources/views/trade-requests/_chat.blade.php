@php
    $chatOpen = in_array($tradeRequest->status->value, ['new', 'price_sent', 'accepted'], true);
    $lastMessageId = $tradeRequest->chatMessages->max('id') ?? 0;
@endphp

<section
    class="rounded-lg bg-white p-6 shadow-sm"
    data-chat
    data-status="{{ $tradeRequest->status->value }}"
    data-last-id="{{ $lastMessageId }}"
    data-poll-url="{{ $pollUrl }}"
    data-send-url="{{ $sendUrl }}"
>
    <h3 class="text-lg font-medium text-gray-900">{{ __('Chat') }}</h3>

    <div data-chat-messages class="mt-4 space-y-3">
        @forelse ($tradeRequest->chatMessages as $message)
            <div
                data-message-id="{{ $message->id }}"
                class="rounded-md p-3 {{ $message->is_price_message ? 'bg-yellow-50 border border-yellow-200' : 'bg-gray-50' }}"
            >
                <div class="flex justify-between gap-4 text-xs text-gray-500">
                    <span>{{ $message->sender->full_name }}</span>
                    <time>{{ $message->sent_at->format('Y-m-d H:i') }}</time>
                </div>
                <p class="mt-2 whitespace-pre-wrap text-sm text-gray-800">{{ $message->message_text }}</p>
            </div>
        @empty
            <p data-no-messages class="text-sm text-gray-500">{{ __('No messages yet.') }}</p>
        @endforelse
    </div>

    @if ($chatOpen)
        <form data-chat-form method="POST" class="mt-5">
            @csrf
            <x-input-label for="message_text" :value="__('Message')" />
            <textarea
                id="message_text"
                name="message_text"
                rows="3"
                maxlength="1000"
                required
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
            ></textarea>
            <p data-chat-error class="mt-2 hidden text-sm text-red-600"></p>
            <div class="mt-3">
                <x-primary-button>{{ __('Send message') }}</x-primary-button>
            </div>
        </form>
    @else
        <p class="mt-4 text-sm text-gray-500">{{ __('Chat is read-only because this request is closed.') }}</p>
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

        const appendMessage = (message) => {
            root.querySelector('[data-no-messages]')?.remove();

            const item = document.createElement('div');
            item.dataset.messageId = String(message.id);
            item.className = message.is_price_message
                ? 'rounded-md border border-yellow-200 bg-yellow-50 p-3'
                : 'rounded-md bg-gray-50 p-3';

            const meta = document.createElement('div');
            meta.className = 'flex justify-between gap-4 text-xs text-gray-500';

            const sender = document.createElement('span');
            sender.textContent = message.sender_name;

            const time = document.createElement('time');
            time.textContent = new Date(message.sent_at).toLocaleString();

            const text = document.createElement('p');
            text.className = 'mt-2 whitespace-pre-wrap text-sm text-gray-800';
            text.textContent = message.message_text;

            meta.append(sender, time);
            item.append(meta, text);
            messagesContainer.append(item);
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
