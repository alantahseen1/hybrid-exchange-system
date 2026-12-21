import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// A form with data-confirm="question" is sent only after the user confirms it in the shared dialog.
const dialog = document.querySelector('[data-confirm-dialog]');
let pendingForm = null;

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!dialog || !form.dataset.confirm || form.dataset.confirmed) {
        return;
    }

    event.preventDefault();
    pendingForm = form;

    const accept = dialog.querySelector('[data-confirm-accept]');
    dialog.querySelector('[data-confirm-title]').textContent = form.dataset.confirm;
    dialog.querySelector('[data-confirm-text]').textContent = form.dataset.confirmText ?? '';
    accept.textContent = form.dataset.confirmButton ?? accept.dataset.default;
    accept.className = 'btn ' + (form.dataset.confirmDanger === undefined ? 'btn-primary' : 'btn-danger-solid');
    dialog.showModal();
});

dialog?.querySelector('[data-confirm-accept]').addEventListener('click', () => {
    dialog.close();

    if (pendingForm) {
        pendingForm.dataset.confirmed = '1';
        pendingForm.requestSubmit();
    }
});

dialog?.querySelector('[data-confirm-cancel]').addEventListener('click', () => dialog.close());

// The back button can restore a page whose form was already confirmed.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('[data-confirmed]').forEach((form) => delete form.dataset.confirmed);
});
