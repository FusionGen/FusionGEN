'use strict';

// Canonical source: public/assets/fusiongen/js/form-request.js.
// Module copies are shipped ready-to-use; the contract test prevents drift.
(() => {
    if (window.FusionFormRequest) return;
    let tail = Promise.resolve();
    let csrfName = '';

    const localUrl = value => {
        const url = new URL(value, window.location.href);
        if (url.origin !== window.location.origin || !/^https?:$/.test(url.protocol)) {
            throw new Error('cross_origin_form_request');
        }
        return url;
    };
    const update = result => {
        if (!result || typeof result.csrfHash !== 'string' || result.csrfHash === '') return;
        const name = typeof result.csrfName === 'string' ? result.csrfName : csrfName;
        if (!/^[A-Za-z0-9_-]{1,128}$/.test(name)) return;
        csrfName = name;
        document.querySelectorAll('input[type="hidden"]').forEach(input => {
            if (input instanceof HTMLInputElement && input.name === name) input.value = result.csrfHash;
        });
        if (document.body) {
            document.body.dataset.csrfName = name;
            document.body.dataset.csrfHash = result.csrfHash;
        }
    };
    const json = async response => {
        try { return await response.clone().json(); } catch { return null; }
    };
    const run = (lockName, task) => {
        const execute = () => window.navigator?.locks
            ? window.navigator.locks.request(lockName, task) : task();
        const result = tail.then(execute, execute);
        tail = result.then(() => undefined, () => undefined);
        return result;
    };
    window.FusionFormRequest = Object.freeze({
        version: 1,
        fetch(form, value, options = {}) {
            if (!(form instanceof HTMLFormElement)) return Promise.reject(new Error('form_missing'));
            const action = localUrl(form.getAttribute('action') || window.location.href);
            const url = localUrl(value);
            // Native public forms are sibling routes, including index.php/subdirectory installs.
            const tokenUrl = localUrl(new URL(form.dataset.csrfUrl || 'captcha/csrf', new URL('.', action)).href);
            return run('fusiongen-csrf:' + tokenUrl.pathname, async () => {
                const preflight = await fetch(tokenUrl.href, {
                    credentials: 'same-origin', cache: 'no-store',
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                });
                const token = await json(preflight);
                if (!preflight.ok || !token || typeof token.csrfName !== 'string'
                    || !/^[A-Za-z0-9_-]{1,128}$/.test(token.csrfName)
                    || typeof token.csrfHash !== 'string' || token.csrfHash === '') {
                    throw new Error('csrf_preflight_failed');
                }
                update(token);
                const body = typeof options.body === 'function' ? options.body() : options.body;
                if (!(body instanceof FormData) && !(body instanceof URLSearchParams)) {
                    throw new Error('invalid_form_body');
                }
                body.set(token.csrfName, token.csrfHash);
                const headers = new Headers(options.headers || {});
                headers.set('X-Requested-With', 'XMLHttpRequest');
                let response = await fetch(url.href, {method: 'POST', credentials: 'same-origin', headers, body});
                let result = await json(response);
                update(result);
                if (response.status === 403 && result?.error === 'csrf_expired'
                    && result.csrfName === token.csrfName && typeof result.csrfHash === 'string'
                    && result.csrfHash !== '') {
                    // Only this filter rejection guarantees that the controller did not run.
                    // Reuse the exact user-data snapshot, changing only its rejected CSRF token.
                    body.set(token.csrfName, result.csrfHash);
                    response = await fetch(url.href, {method: 'POST', credentials: 'same-origin', headers, body});
                    result = await json(response);
                    update(result);
                }
                return response;
            });
        },
    });
})();
