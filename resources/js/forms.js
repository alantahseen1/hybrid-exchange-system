import { readable, total } from './decimal';

const sendingButton = (event) => event.submitter
    ?? event.target.querySelector('[type="submit"], button:not([type])');

const stopSending = (form) => {
    delete form.dataset.sending;
    form.querySelectorAll('.is-sending').forEach((button) => {
        button.classList.remove('is-sending');
        button.removeAttribute('aria-busy');
    });
};

export const setUpForms = () => {
    // Stop a second submit of the same form while the first one is being sent.
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (event.defaultPrevented) {
            return;
        }

        if (form.dataset.sending) {
            event.preventDefault();
            return;
        }

        form.dataset.sending = '1';
        const button = sendingButton(event);
        // A fast answer needs no spinner.
        window.setTimeout(() => {
            if (form.dataset.sending && button?.classList.contains('btn')) {
                button.classList.add('is-sending');
                button.setAttribute('aria-busy', 'true');
            }
        }, 150);
        // Allow another try if the page did not change, for example when the connection failed.
        window.setTimeout(() => stopSending(form), 10000);
    });

    window.addEventListener('pageshow', () => {
        document.querySelectorAll('[data-sending]').forEach(stopSending);
    });

    // Arrow keys and the mouse wheel must never change an amount of money by accident.
    document.addEventListener('keydown', (event) => {
        if (event.target.type === 'number' && ['ArrowUp', 'ArrowDown'].includes(event.key)) {
            event.preventDefault();
        }
    });

    document.addEventListener('wheel', () => {
        if (document.activeElement?.type === 'number') {
            document.activeElement.blur();
        }
    }, { passive: true });

    // Show the total while the price is typed, and catch a total that the server would refuse.
    document.querySelectorAll('[data-live-total]').forEach((output) => {
        const form = output.closest('form');
        const price = form.elements[output.dataset.price];

        const update = () => {
            const quantity = output.dataset.quantity ?? form.elements.quantity.value;
            const unit = output.dataset.unit ?? form.elements.counter_asset_id.selectedOptions[0]?.dataset.unit ?? '';
            const result = total(quantity, price.value);

            output.textContent = result ? (result.text + ' ' + unit).trim() : '-';
            price.setCustomValidity(result && !result.valid ? output.dataset.invalid : '');
        };

        form.addEventListener('input', update);
        form.addEventListener('change', update);
        update();
    });

    // Show a typed amount with commas and its unit, also in the confirm question, so an extra zero is easy to see.
    document.querySelectorAll('[data-readable-amount]').forEach((output) => {
        const form = output.closest('form');
        const { amount, asset_id: asset } = form.elements;

        const update = () => {
            const number = readable(amount.value);
            const unit = asset.selectedOptions[0]?.dataset.unit ?? '';

            output.textContent = number ? (number + ' ' + unit).trim() : '';
            form.dataset.confirm = form.dataset.confirmTemplate.replace(':amount', () => output.textContent);
        };

        form.addEventListener('input', update);
        form.addEventListener('change', update);
        update();
    });

    // An asset cannot be paid with itself, so the same asset cannot be chosen twice.
    document.querySelectorAll('select[name="counter_asset_id"]').forEach((counter) => {
        const asset = counter.form.elements.asset_id;

        const update = () => {
            [...counter.options].forEach((option) => {
                option.disabled = option.value !== '' && option.value === asset.value;
            });

            if (counter.selectedOptions[0]?.disabled) {
                counter.value = '';
                counter.dispatchEvent(new Event('change', { bubbles: true }));
            }
        };

        asset.addEventListener('change', update);
        update();
    });

    // Fill in the office price when a walk-in trade is dollars paid in dinars. A price typed by staff is never replaced.
    document.querySelectorAll('[data-office-price]').forEach((hint) => {
        const { elements } = hint.closest('form');
        const price = elements[hint.dataset.officePrice];

        const suggest = () => {
            const matches = elements.asset_id.value === hint.dataset.asset
                && elements.counter_asset_id.value === hint.dataset.counterAsset;

            return (matches && hint.dataset[elements.trade_type.value]) || '';
        };

        // When staff come back to change a trade, the price can already be the office price.
        let filled = price.value === suggest() ? price.value : '';

        const update = () => {
            const suggestion = suggest();

            if ((price.value === '' || price.value === filled) && suggestion !== price.value) {
                price.value = filled = suggestion;
                price.dispatchEvent(new Event('input', { bubbles: true }));
            }

            hint.hidden = suggestion === '' || price.value !== suggestion;
        };

        price.form.addEventListener('change', update);
        price.addEventListener('input', () => {
            hint.hidden = price.value === '' || price.value !== filled;
        });
        update();
    });

    // "Dollar to dinar" and "dinar to dollar" fill in the first three choices of a trade.
    document.querySelectorAll('[data-exchange]').forEach((button) => {
        button.addEventListener('click', () => {
            const { trade_type: tradeType, asset_id: asset, counter_asset_id: counter, quantity } = button.form.elements;

            tradeType.value = button.dataset.exchange;
            asset.value = button.dataset.asset;
            asset.dispatchEvent(new Event('change', { bubbles: true }));
            counter.value = button.dataset.counterAsset;
            counter.dispatchEvent(new Event('change', { bubbles: true }));
            quantity.focus();
        });
    });
};
