'use strict';

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || ! form.classList.contains('vote-form')) {
        return;
    }
    event.preventDefault();
    if (form.dataset.busy === '1') return;
    form.dataset.busy = '1';
    const popup = window.open('', '_blank');
    if (popup !== null) {
        popup.opener = null;
    }
    const button = form.querySelector('button[type="submit"]');
    if (button instanceof HTMLButtonElement) {
        button.disabled = true;
    }
    try {
        if (!window.FusionFormRequest) {
            const helperUrl = new URL(form.dataset.formRequestUrl, window.location.href);
            if (helperUrl.origin !== window.location.origin) throw new Error('cross_origin_form_request');
            await import(helperUrl.href);
        }
        const action = form.getAttribute('action') || window.location.href;
        const response = await window.FusionFormRequest.fetch(form, action, {
            headers: { Accept: 'application/json' },
            body: () => new FormData(form),
        });
        const result = await response.json();
        if (response.ok && result?.status === 'success' && typeof result.url === 'string') {
            if (popup !== null) {
                popup.location.replace(result.url);
            } else {
                window.location.assign(result.url);
                return;
            }
            window.location.reload();
            return;
        }
        popup?.close();
        const status = document.getElementById('vote-status');
        if (status instanceof HTMLElement) {
            status.textContent = result?.errors?.vote || form.dataset.unavailable || '';
        }
    } catch {
        popup?.close();
        const status = document.getElementById('vote-status');
        if (status instanceof HTMLElement) {
            status.textContent = form.dataset.unavailable || '';
        }
    } finally {
        delete form.dataset.busy;
        if (button instanceof HTMLButtonElement) {
            button.disabled = false;
        }
    }
});
