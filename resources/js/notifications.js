// Shows staff and clients what waits for them. The server is asked less often while the tab is hidden.
const VISIBLE = 15000;
const HIDDEN = 60000;
const MOST_REMEMBERED = 200;

(() => {
    const box = document.querySelector('[data-notifications]');
    if (!box) {
        return;
    }

    const rows = box.querySelector('[data-notifications-rows]');
    const template = box.querySelector('template');
    const more = box.querySelector('[data-notifications-more]');
    const stopped = document.querySelector('[data-notifications-stopped]');
    const staysOpen = box.dataset.stays !== undefined;
    const openRequest = Number(box.dataset.openRequest || 0);
    const idleLimit = Number(box.dataset.idleMinutes || 0) * 60000;
    const storageKey = 'seen-notifications:' + box.dataset.account;
    const pageTitle = document.title;
    let feed = JSON.parse(box.dataset.notifications);
    let seen = {};
    let timer = null;
    let failures = 0;
    let isChecking = false;
    let isPaused = false;
    let lastUsed = Date.now();

    const isVisible = () => document.visibilityState === 'visible';

    const readSeen = () => {
        try {
            seen = JSON.parse(window.localStorage.getItem(storageKey)) ?? {};
        } catch {
            // Without storage, only this page remembers what was seen.
        }
    };

    const markSeen = (items) => {
        const unseen = items.filter(isNew);

        if (unseen.length === 0) {
            return;
        }

        unseen.forEach(({ key, marker }) => {
            delete seen[key];
            seen[key] = marker;
        });
        seen = Object.fromEntries(Object.entries(seen).slice(-MOST_REMEMBERED));

        try {
            window.localStorage.setItem(storageKey, JSON.stringify(seen));
        } catch {
            // See readSeen.
        }
    };

    // A newer message of the same chat has another marker, so it is new again.
    const isNew = ({ key, marker }) => seen[key] !== marker;

    const addRow = (item) => {
        const row = template.content.firstElementChild.cloneNode(true);

        row.href = item.url;
        row.querySelector('[data-title]').textContent = item.title;
        row.querySelector('[data-time]').textContent = item.time;
        row.querySelector('[data-name]').textContent = item.name;
        row.querySelector('[data-text]').textContent = item.text;
        row.addEventListener('click', () => markSeen([item]));
        rows.append(row);
    };

    const show = () => {
        readSeen();

        // People who look at a request see its price and chat there.
        if (openRequest && isVisible()) {
            markSeen(feed.items.filter((item) => item.request_id === openRequest));
        }

        const newItems = feed.items.filter(isNew);
        const count = feed.waiting + newItems.filter((item) => item.kind === 'chat').length;
        // On the home page, a request or a price stays until it is handled. A message stays until it is read.
        const shown = staysOpen ? feed.items.filter((item) => item.kind !== 'chat' || isNew(item)) : newItems;
        const most = staysOpen ? shown.length : 3;

        document.title = (count > 0 ? '(' + count + ') ' : '') + pageTitle;
        document.querySelectorAll('[data-notifications-badge]').forEach((badge) => {
            badge.textContent = count > 0 ? String(count) : '';
        });
        document.querySelectorAll('[data-new-requests-total]').forEach((total) => {
            total.textContent = String(feed.waiting);
            total.classList.toggle('text-brand-700', feed.waiting > 0);
            total.classList.toggle('text-gray-400', feed.waiting === 0);
        });

        rows.replaceChildren();
        shown.slice(0, most).forEach(addRow);
        more.hidden = shown.length <= most;
        more.textContent = box.dataset.more.replace(':count', String(shown.length - most));
        box.hidden = shown.length === 0;

        // What was already shown on the home page does not open a window on the next page.
        if (staysOpen && isVisible()) {
            markSeen(shown.filter((item) => item.kind !== 'chat'));
        }
    };

    const schedule = () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(check, isVisible() ? VISIBLE : HIDDEN);
    };

    const check = async () => {
        if (isChecking) {
            return;
        }

        if (idleLimit > 0 && Date.now() - lastUsed > idleLimit) {
            isPaused = true;
            return;
        }

        isChecking = true;
        let isLoggedOut = false;

        try {
            const response = await fetch(box.dataset.url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            isLoggedOut = response.redirected || response.status === 401 || response.status === 403;

            if (!response.ok || response.redirected) {
                throw new Error('Checking for news failed.');
            }

            const answer = await response.json();
            failures = 0;
            stopped.hidden = true;

            // Nothing is drawn again without a reason, so a screen reader stays quiet.
            if (JSON.stringify(answer) !== JSON.stringify(feed)) {
                feed = answer;
                show();
            }
        } catch {
            failures += 1;
            // One lost answer is normal. People must know when the page really does not check any more.
            stopped.hidden = !isLoggedOut && failures < 3;
        } finally {
            isChecking = false;
        }

        if (!isLoggedOut) {
            schedule();
        }
    };

    box.querySelector('[data-notifications-close]')?.addEventListener('click', () => {
        markSeen(feed.items);
        show();
    });

    // Another tab of the same person marked something as seen.
    window.addEventListener('storage', (event) => {
        if (event.key === storageKey) {
            show();
        }
    });

    ['pointerdown', 'keydown'].forEach((name) => document.addEventListener(name, () => {
        lastUsed = Date.now();

        if (isPaused) {
            isPaused = false;
            check();
        }
    }));

    document.addEventListener('visibilitychange', () => {
        if (isVisible() && stopped.hidden && !isPaused) {
            show();
            window.clearTimeout(timer);
            check();
        }
    });

    // The back button can show an old copy of the page.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            show();
        }
    });

    if (box.dataset.listsRequests !== undefined) {
        readSeen();
        markSeen(feed.items.filter((item) => item.kind === 'request'));
    }

    show();
    schedule();
})();
