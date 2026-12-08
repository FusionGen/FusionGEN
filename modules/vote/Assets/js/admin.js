'use strict';

(() => {
    const form = document.getElementById('vote-admin-form');
    if (!(form instanceof HTMLFormElement)) {
        return;
    }
    const url = form.elements.namedItem('vote_url');
    if (!(url instanceof HTMLInputElement)) {
        return;
    }
    const callbackDetails = form.querySelector('[data-vote-callback-details]');
    const callbackUnsupported = form.querySelector('[data-vote-callback-unsupported]');
    const callbackProvider = form.querySelector('[data-vote-callback-provider]');
    const callbackMethod = form.querySelector('[data-vote-callback-method]');
    const callbackUrl = form.querySelector('[data-vote-callback-url]');
    const renderCallback = (result) => {
        const supported = result.callbackSupported === true;
        if (callbackDetails instanceof HTMLElement) {
            callbackDetails.hidden = !supported;
        }
        if (callbackUnsupported instanceof HTMLElement) {
            callbackUnsupported.hidden = supported;
        }
        if (callbackProvider instanceof HTMLElement) {
            callbackProvider.textContent = supported && typeof result.callbackProvider === 'string'
                ? result.callbackProvider
                : '';
        }
        if (callbackMethod instanceof HTMLElement) {
            callbackMethod.textContent = supported && typeof result.callbackMethod === 'string'
                ? result.callbackMethod
                : '';
        }
        if (callbackUrl instanceof HTMLElement) {
            callbackUrl.textContent = supported && typeof result.callbackUrl === 'string'
                ? result.callbackUrl
                : '';
        }
    };
    url.addEventListener('change', async () => {
        const csrf = form.querySelector('input[type="hidden"]');
        const body = new FormData();
        body.set('url', url.value);
        if (csrf instanceof HTMLInputElement) {
            body.set(csrf.name, csrf.value);
        }
        try {
            const response = await fetch(form.dataset.autofill || '', {
                method: 'POST', credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }, body,
            });
            const result = await response.json();
            if (csrf instanceof HTMLInputElement && typeof result.csrfHash === 'string') {
                csrf.value = result.csrfHash;
            }
            if (! response.ok) {
                renderCallback({ callbackSupported: false });
                return;
            }
            renderCallback(result);
            const name = form.elements.namedItem('vote_sitename');
            const image = form.elements.namedItem('vote_image');
            if (name instanceof HTMLInputElement && name.value === '' && typeof result.name === 'string') {
                name.value = result.name;
            }
            if (image instanceof HTMLInputElement && typeof result.image === 'string' && result.image !== '') {
                image.value = result.image;
            }
        } catch {
            const status = document.getElementById('vote-admin-status');
            if (status instanceof HTMLElement) {
                status.textContent = '';
            }
        }
    });
})();
