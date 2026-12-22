import { estimate, largestQuantity, readable, total } from './decimal';

const sendingButton = (event) => event.submitter
    ?? event.target.querySelector('[type="submit"], button:not([type])');

const MITHQAL_GRAMS = '5';

const chosenOption = (form) => form.elements.asset_id.selectedOptions[0];

// Gold is typed in mithqal or in grams. Everything else has one unit.
const typedInMithqal = (form) => chosenOption(form)?.dataset.gold !== undefined
    && form.elements.quantity_unit?.value === 'mithqal';

const unitOf = (form) => {
    const option = chosenOption(form);

    return option?.dataset.gold === undefined
        ? option?.dataset.unit ?? ''
        : form.querySelector('[name="quantity_unit"]:checked').dataset.unit;
};

/** "400 g" for 80 mithqal, or an empty text when the amount is not in mithqal. */
const inGrams = (form, amount) => {
    const grams = typedInMithqal(form) ? total(amount, MITHQAL_GRAMS) : null;

    return grams ? grams.text + ' ' + chosenOption(form).dataset.unit : '';
};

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

    // Gold can be typed in mithqal or in grams. The units next to the fields and the limits follow the choice.
    document.querySelectorAll('[data-gold-unit]').forEach((choice) => {
        const { form } = choice;
        const { quantity, agreed_price: price, counter_asset_id: counter } = form.elements;
        const assetUnit = form.querySelector('[data-asset-unit]');
        const priceUnit = form.querySelector('[data-price-unit]');
        const grams = form.querySelector('[data-in-grams]');
        const maxGrams = quantity?.max;

        const update = () => {
            const isGold = chosenOption(form)?.dataset.gold !== undefined;
            const unit = unitOf(form);

            choice.hidden = choice.disabled = !isGold;

            if (quantity) {
                quantity.max = typedInMithqal(form) ? maxGrams / MITHQAL_GRAMS : maxGrams;
                assetUnit.textContent = unit;
                grams.textContent = inGrams(form, quantity.value) && '= ' + inGrams(form, quantity.value);
            }

            if (priceUnit) {
                const paid = counter.selectedOptions[0]?.dataset.unit;

                price.step = typedInMithqal(form) ? '0.001' : '0.0001';
                price.min = price.step;
                priceUnit.textContent = paid && unit ? paid + ' / ' + unit : '';
            }
        };

        form.addEventListener('input', update);
        form.addEventListener('change', update);
        update();
    });

    // Show a client about how much the trade will cost, with the reference price. The office sends the real price later.
    document.querySelectorAll('[data-estimate]').forEach((box) => {
        const form = box.closest('form');
        const prices = JSON.parse(box.dataset.estimate);
        const { quantity, asset_id: asset, counter_asset_id: counter } = form.elements;

        const update = () => {
            const type = form.elements.trade_type.value;
            const price = prices[asset.value]?.[counter.value]?.[type];
            const paid = counter.selectedOptions[0]?.dataset;
            const units = typedInMithqal(form) ? MITHQAL_GRAMS : 1;
            const text = price && quantity.checkValidity()
                ? estimate(quantity.value, price, units, Number(paid.decimals))
                : null;

            box.hidden = text === null;
            box.querySelector('[data-estimate-total]').textContent = text === null ? '' : text + ' ' + paid.unit;
            box.querySelectorAll('[data-estimate-label]').forEach((label) => {
                label.hidden = label.dataset.estimateLabel !== type;
            });
        };

        form.addEventListener('input', update);
        form.addEventListener('change', update);
        update();
    });

    // "Max" fills in the most a client can sell, or can buy at the reference price, with the balance they have.
    document.querySelectorAll('[data-max]').forEach((button) => {
        const { form } = button;
        const balances = JSON.parse(button.dataset.max);
        const prices = JSON.parse(form.querySelector('[data-estimate]').dataset.estimate);
        const { quantity, asset_id: asset, counter_asset_id: counter } = form.elements;
        const balanceLine = form.querySelector('[data-max-balance]');
        // The quantity that Max wrote. It follows the other choices until the client types another number.
        let filled = null;

        const isBuy = () => form.elements.trade_type.value === 'buy';
        const missingChoice = () => [form.elements.trade_type[0], asset, ...(isBuy() ? [counter] : [])]
            .find((field) => !field.checkValidity());

        const showNote = (name) => form.querySelectorAll('[data-max-note]').forEach((note) => {
            note.hidden = note.dataset.maxNote !== name;
        });

        const fill = () => {
            const price = isBuy() ? prices[asset.value]?.[counter.value]?.buy : '1';
            const result = price && largestQuantity(
                balances[isBuy() ? counter.value : asset.value].amount,
                price,
                typedInMithqal(form) ? MITHQAL_GRAMS : 1,
                isBuy() ? Number(chosenOption(form).dataset.decimals) : 4,
                quantity.max,
            );

            quantity.value = filled = result?.text ?? '';
            quantity.dispatchEvent(new Event('input', { bubbles: true }));

            if (!price) {
                showNote('price');
            } else if (!result) {
                showNote('empty');
            } else {
                showNote(isBuy() && !result.isLimited ? 'limit' : null);
            }
        };

        const update = () => {
            const isReady = form.elements.trade_type.value !== '' && !missingChoice();

            balanceLine.hidden = !isReady;
            balanceLine.querySelector('span').textContent = isReady
                ? balances[isBuy() ? counter.value : asset.value].text
                : '';

            if (filled !== null && isReady) {
                fill();
            }
        };

        button.addEventListener('click', () => {
            const missing = missingChoice();

            // The browser points at the choice that is still missing.
            missing ? missing.reportValidity() : fill();
        });
        quantity.addEventListener('input', () => {
            if (quantity.value !== filled) {
                filled = null;
                showNote(null);
            }
        });
        form.addEventListener('change', (event) => {
            if (event.target !== quantity) {
                update();
            }
        });
        update();
    });

    // Show the total while the price is typed, and catch a total that the server would refuse.
    document.querySelectorAll('[data-live-total]').forEach((output) => {
        const form = output.closest('form');
        const price = form.elements[output.dataset.price];

        const update = () => {
            const quantity = output.dataset.quantity ?? form.elements.quantity.value;
            const unit = output.dataset.unit ?? form.elements.counter_asset_id.selectedOptions[0]?.dataset.unit ?? '';
            const result = total(quantity, price.value, output.dataset.priceFor);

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
        const { amount } = form.elements;

        const update = () => {
            const number = readable(amount.value);
            const grams = inGrams(form, amount.value);

            output.textContent = number ? (number + ' ' + unitOf(form)).trim() + (grams && ' (' + grams + ')') : '';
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
