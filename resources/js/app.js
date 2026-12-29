import './bootstrap';

const loadedText = (name) => document.body.dataset[name];

// After a failed submission the summary of errors is the first thing a person should reach.
document.querySelector('[data-error-summary]')?.focus();

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-password-toggle]');

    if (toggle) {
        const input = document.getElementById(toggle.getAttribute('aria-controls'));
        const show = input.type === 'password';

        input.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(show));
        toggle.setAttribute('aria-label', show ? toggle.dataset.labelHide : toggle.dataset.labelShow);
        toggle.querySelectorAll('[data-icon]').forEach((icon) => icon.classList.toggle('hidden'));

        return;
    }

    const opener = event.target.closest('[data-dialog-open]');

    if (opener) {
        document.getElementById(opener.dataset.dialogOpen)?.showModal();

        return;
    }

    if (event.target.closest('[data-dialog-close]')) {
        event.target.closest('dialog')?.close();
    }
});

const setBusy = (form, busy) => {
    form.setAttribute('aria-busy', String(busy));
    form.querySelectorAll('button[type="submit"]').forEach((button) => {
        button.disabled = busy;
        button.querySelector('[data-spinner]')?.classList.toggle('hidden', !busy);
    });
};

// Livewire forms have their own loading state. The delay lets the browser read the pressed button first.
document.addEventListener('submit', (event) => {
    if (!event.defaultPrevented && !event.target.hasAttribute('wire:submit')) {
        setTimeout(() => setBusy(event.target, true));
    }
});

// The browser's back button can show the page exactly as it was left, with its buttons still disabled.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        document.querySelectorAll('form[aria-busy="true"]').forEach((form) => setBusy(form, false));
    }
});

document.addEventListener('livewire:init', () => {
    window.Livewire.interceptRequest(({ onError }) => {
        onError(({ response, preventDefault }) => {
            if (response.status === 419) {
                preventDefault();

                if (window.confirm(loadedText('pageExpired'))) {
                    window.location.reload();
                }
            } else if ([401, 403, 404, 409].includes(response.status)) {
                // Access has changed since the page was opened. Loading it again shows the right explanation.
                preventDefault();
                window.location.reload();
            }
        });
    });
});
