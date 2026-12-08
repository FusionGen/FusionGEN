'use strict';

(() => {
    const form = document.querySelector('[data-example-form]');
    const result = document.querySelector('[data-example-result]');
    const status = document.querySelector('[data-example-status]');
    if (
        !(form instanceof HTMLFormElement)
        || !(result instanceof HTMLElement)
        || !(status instanceof HTMLElement)
    ) {
        return;
    }

    const updateCsrf = (csrf) => {
        if (!csrf || typeof csrf.name !== 'string' || typeof csrf.hash !== 'string') {
            return;
        }

        const input = form.elements.namedItem(csrf.name);
        if (input instanceof HTMLInputElement) {
            input.value = csrf.hash;
        }
    };

    const requestJson = async (url, options = {}) => {
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 5000);
        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: controller.signal,
                ...options,
            });
            const payload = await response.json();
            updateCsrf(payload.csrf);
            if (!response.ok) {
                throw new Error();
            }

            return payload;
        } finally {
            window.clearTimeout(timeout);
        }
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        result.textContent = '';

        try {
            const payload = await requestJson(form.action, {
                method: 'POST',
                body: new FormData(form),
            });
            result.textContent = typeof payload.message === 'string'
                ? payload.message
                : '';
        } catch {
            result.textContent = form.dataset.statusUnavailable || '';
        }
    });

    const statusUrl = form.dataset.statusUrl;
    if (!statusUrl) {
        return;
    }

    status.textContent = form.dataset.checkingStatus || '';
    requestJson(statusUrl)
        .then((payload) => {
            status.textContent = typeof payload.message === 'string'
                ? payload.message
                : '';
        })
        .catch(() => {
            status.textContent = form.dataset.statusUnavailable || '';
        });
})();
