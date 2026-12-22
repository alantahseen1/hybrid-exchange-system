// The chat asks for news often while people are active, and less often when nothing happens.
const FASTEST = 5000;
const SLOWEST = 30000;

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
    let delay = FASTEST;
    let timer = null;
    let isPolling = false;
    let isSending = false;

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
        time.dir = 'ltr';
        time.className = 'whitespace-nowrap';
        time.textContent = message.sent_at;

        const text = document.createElement('p');
        text.dir = 'auto';
        text.className = 'whitespace-pre-wrap break-words text-sm';
        text.textContent = message.message_text;

        meta.append(sender, time);
        item.append(meta, text);
        messagesContainer.append(item);
        scrollToEnd();
        lastId = Math.max(lastId, Number(message.id));
        root.dataset.lastId = String(lastId);
    };

    // Without a form the request is closed, so nothing can change any more.
    const schedule = () => {
        window.clearTimeout(timer);

        if (form && document.visibilityState === 'visible') {
            timer = window.setTimeout(poll, delay);
        }
    };

    const speedUp = () => {
        if (delay !== FASTEST) {
            delay = FASTEST;
            schedule();
        }
    };

    const poll = async () => {
        if (isPolling) {
            return;
        }

        isPolling = true;

        try {
            const hasNews = await fetchNews();
            delay = hasNews ? FASTEST : Math.min(delay * 1.5, SLOWEST);
        } catch {
            delay = SLOWEST;
        } finally {
            isPolling = false;
        }

        schedule();
    };

    const fetchNews = async () => {
        const separator = root.dataset.pollUrl.includes('?') ? '&' : '?';
        const response = await fetch(
            root.dataset.pollUrl + separator + 'after_id=' + lastId,
            { headers: { Accept: 'application/json' }, credentials: 'same-origin' },
        );

        if (!response.ok) {
            throw new Error('Polling failed.');
        }

        const data = await response.json();
        if (data.status !== root.dataset.status) {
            window.location.reload();
            return true;
        }

        data.messages.forEach(appendMessage);

        return data.messages.length > 0;
    };

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        errorElement.classList.add('hidden');

        const messageText = form.elements.message_text.value.trim();
        if (!messageText) {
            errorElement.textContent = root.dataset.emptyText;
            errorElement.classList.remove('hidden');
            return;
        }

        if (isSending) {
            return;
        }

        isSending = true;

        try {
            await send(messageText);
        } catch {
            errorElement.textContent = root.dataset.failedText;
            errorElement.classList.remove('hidden');
        } finally {
            isSending = false;
        }
    });

    const send = async (messageText) => {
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
            // Only the texts of the form rules are in the language of the reader.
            const data = response.status === 422 ? await response.json() : {};
            errorElement.textContent = data.errors?.message_text?.[0]
                ?? (response.status === 429 ? root.dataset.waitText : root.dataset.failedText);
            errorElement.classList.remove('hidden');
            return;
        }

        const data = await response.json();
        appendMessage(data.message);
        form.reset();
        speedUp();
    };

    form?.addEventListener('input', speedUp);

    document.addEventListener('visibilitychange', () => {
        window.clearTimeout(timer);

        if (form && document.visibilityState === 'visible') {
            delay = FASTEST;
            poll();
        }
    });

    schedule();
})();
