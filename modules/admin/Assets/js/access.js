(() => {
    'use strict';

    const form = document.querySelector('.admin-access-form');
    const errorBox = document.querySelector('[data-access-error]');
    if (!(form instanceof HTMLFormElement) || !(errorBox instanceof HTMLElement)) {
        return;
    }
    const button = form.querySelector('button[type="submit"]');
    const csrf = form.querySelector('input[type="hidden"]');
    if (!(button instanceof HTMLButtonElement) || !(csrf instanceof HTMLInputElement)) {
        return;
    }
    let navigating = false;
    const setBusy = (busy) => {
        button.disabled = busy;
        if (busy) {
            form.setAttribute('aria-busy', 'true');
        } else {
            form.removeAttribute('aria-busy');
        }
    };
    window.addEventListener('pageshow', (event) => {
        if (event.persisted && navigating) {
            navigating = false;
            setBusy(false);
        }
    });
    const message = (text) => {
        errorBox.textContent = text;
        errorBox.hidden = text === '';
    };
    const localUrl = (value) => {
        const url = new URL(value, window.location.href);
        if (url.origin !== window.location.origin || !['http:', 'https:'].includes(url.protocol)) {
            throw new Error(form.dataset.requestFailed);
        }
        return url.href;
    };
    const restart = (target, text = form.dataset.sessionExpired) => {
        form.querySelectorAll('input[type="password"], input[name="code"]').forEach((input) => {
            input.value = '';
        });
        message(text);
        window.location.assign(localUrl(target || form.dataset.restartUrl));
        navigating = true;
    };
    const request = async (url, options = {}) => {
        const controller = new AbortController();
        const timer = window.setTimeout(() => controller.abort(), 15000);
        try {
            const response = await window.fetch(localUrl(url), {
                ...options,
                credentials: 'same-origin',
                mode: 'same-origin',
                cache: 'no-store',
                redirect: 'error',
                signal: controller.signal,
                headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
            });
            const payload = await response.json();
            if (!payload || typeof payload !== 'object') {
                throw new Error(form.dataset.requestFailed);
            }
            return {response, payload};
        } finally {
            window.clearTimeout(timer);
        }
    };
    const preflight = async () => {
        const {response, payload} = await request(form.dataset.tokenUrl);
        if ([401, 409].includes(response.status) || (response.status === 403 && payload.redirect)) {
            restart(payload.redirect, payload.message);
            return false;
        }
        if (!response.ok || payload.status !== 'success'
            || typeof payload.csrfName !== 'string' || payload.csrfName !== csrf.name
            || typeof payload.csrfHash !== 'string' || payload.csrfHash === '') {
            throw new Error(form.dataset.requestFailed);
        }
        // Do not send credentials from a form opened for another identity or PIN setup state.
        if (String(payload.accountId) !== form.dataset.accountId
            || payload.configured !== (form.dataset.configured === '1')) {
            restart(null);
            return false;
        }
        csrf.value = payload.csrfHash;
        return true;
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (button.disabled || !form.reportValidity()) {
            return;
        }
        setBusy(true);
        message('');
        try {
            for (let attempt = 0; attempt < 2; attempt += 1) {
                if (!await preflight()) {
                    return;
                }
                const {response, payload} = await request(form.action, {
                    method: 'POST', body: new FormData(form),
                });
                if (typeof payload.csrfHash === 'string' && payload.csrfHash !== '') {
                    csrf.value = payload.csrfHash;
                }
                // Only this marker guarantees that CSRF rejected the request before PIN processing.
                if (response.status === 403 && payload.status === 'csrf_expired') {
                    if (attempt === 0) {
                        continue;
                    }
                    message(payload.message || form.dataset.requestFailed);
                    return;
                }
                if ([401, 409].includes(response.status) || (response.status === 403 && payload.redirect)) {
                    restart(payload.redirect, payload.message);
                    return;
                }
                if (response.ok && payload.status === 'success' && typeof payload.redirect === 'string') {
                    restart(payload.redirect, '');
                    return;
                }
                const errors = payload.errors && typeof payload.errors === 'object'
                    ? Object.values(payload.errors).filter((value) => typeof value === 'string') : [];
                message(errors.join('\n') || payload.message || form.dataset.requestFailed);
                return;
            }
        } catch (error) {
            // Never replay a PIN creation/verification after an ambiguous transport failure.
            message(form.dataset.requestFailed);
        } finally {
            // Navigation is asynchronous: keep the form locked until the next document takes over.
            if (!navigating) {
                setBusy(false);
            }
        }
    });
})();
