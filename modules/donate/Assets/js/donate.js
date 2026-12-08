'use strict';

document.querySelectorAll('.js-donate-checkout').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        if (! window.fetch) {
            return;
        }

        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        const error = form.querySelector('.donate-package__error');
        if (!(button instanceof HTMLButtonElement) || !(error instanceof HTMLElement)) {
            return;
        }
        const label = button.textContent;

        button.disabled = true;
        button.textContent = button.dataset.processing || label;
        error.hidden = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            const payload = await response.json();
            if (typeof payload.csrfHash === 'string' && payload.csrfHash !== '') {
                document.querySelectorAll('.js-donate-checkout').forEach((checkoutForm) => {
                    const csrf = checkoutForm.querySelector('input[type="hidden"]');
                    if (csrf instanceof HTMLInputElement) {
                        csrf.value = payload.csrfHash;
                    }
                });
            }
            if (! response.ok || typeof payload.approvalUrl !== 'string') {
                throw new Error(typeof payload.error === 'string' ? payload.error : '');
            }

            window.location.assign(payload.approvalUrl);
        } catch (failure) {
            if (failure instanceof Error && failure.message !== '') {
                error.textContent = failure.message;
            }
            error.hidden = false;
            button.disabled = false;
            button.textContent = label;
        }
    });
});
