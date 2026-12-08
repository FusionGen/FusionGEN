'use strict';

(() => {
    const form = document.getElementById('ucp-avatar-form');
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    form.addEventListener('submit', async (event) => {
        const submitter = event.submitter;
        if (!(submitter instanceof HTMLButtonElement)) {
            return;
        }
        event.preventDefault();
        const data = new FormData(form);
        data.set('avatar_id', submitter.value);
        const status = document.getElementById('ucp-avatar-status');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: data,
            });
            const result = await response.json();
            const csrf = form.querySelector('input[type="hidden"]');
            if (
                csrf instanceof HTMLInputElement
                && typeof result.csrfHash === 'string'
            ) {
                csrf.value = result.csrfHash;
            }
            if (status instanceof HTMLElement) {
                status.textContent = typeof result.message === 'string'
                    ? result.message
                    : form.dataset.invalid || '';
            }
            if (response.ok) {
                form.querySelectorAll('.ucp-avatar').forEach((avatar) => {
                    avatar.classList.remove('selected');
                });
                submitter.classList.add('selected');
            }
        } catch {
            if (status instanceof HTMLElement) {
                status.textContent = form.dataset.invalid || '';
            }
        }
    });
})();
