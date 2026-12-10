'use strict';

(() => {
    const form = document.getElementById('ucp-avatar-form');
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    let submitting = false;
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submitter = event.submitter;
        if (submitting || !(submitter instanceof HTMLButtonElement)) {
            return;
        }
        submitting = true;
        const buttons = [...form.querySelectorAll('button[type="submit"]')].map(button => [button, button.disabled]);
        buttons.forEach(([button]) => { button.disabled = true; });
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
            if (!result || typeof result !== 'object' || Array.isArray(result)) throw new Error('invalid_response');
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
                    : form.dataset.unavailable || form.dataset.invalid || '';
            }
            if (response.ok && result.status === 'success') {
                form.querySelectorAll('.ucp-avatar').forEach((avatar) => {
                    avatar.classList.remove('selected');
                });
                submitter.classList.add('selected');
            }
        } catch {
            if (status instanceof HTMLElement) {
                status.textContent = form.dataset.unavailable || form.dataset.invalid || '';
            }
        } finally {
            submitting = false;
            buttons.forEach(([button, disabled]) => { button.disabled = disabled; });
        }
    });
})();
