'use strict';

(() => {
    const form = document.querySelector('#auth-login-form');
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const status = document.querySelector('#auth-login-status');
    const captcha = document.querySelector('#auth-captcha-image');
    const refresh = document.querySelector('#auth-captcha-refresh');
    const submit = form.querySelector('button[type=submit]');
    let submitting = false;

    const waitForRecaptcha = async () => {
        const deadline = Date.now() + 7000;
        while (!window.grecaptcha && Date.now() < deadline) {
            await new Promise((resolve) => window.setTimeout(resolve, 50));
        }

        return window.grecaptcha || null;
    };

    const prepareCaptcha = async () => {
        if (form.dataset.captchaProvider === 'fusion_captcha') {
            return window.FusionCaptcha?.prepare(form) || false;
        }
        if (form.dataset.captchaProvider !== 'recaptcha_v3') {
            return true;
        }

        const key = form.dataset.captchaSiteKey || '';
        const action = form.dataset.captchaAction || 'login';
        const field = form.querySelector('[data-captcha-token]');
        if (!(field instanceof HTMLInputElement) || key === '') {
            return false;
        }

        try {
            const recaptcha = await waitForRecaptcha();
            if (!recaptcha) {
                return false;
            }
            const token = await Promise.race([
                new Promise((resolve, reject) => {
                    recaptcha.ready(() => {
                        recaptcha.execute(key, {action}).then(resolve, reject);
                    });
                }),
                new Promise((resolve) => window.setTimeout(() => resolve(''), 7000)),
            ]);
            field.value = typeof token === 'string' ? token : '';

            return field.value !== '';
        } catch {
            return false;
        }
    };

    const resetCaptcha = () => {
        refreshCaptcha();
        if (form.dataset.captchaProvider === 'fusion_captcha') {
            window.FusionCaptcha?.reset(form);
        }
        if (form.dataset.captchaProvider === 'recaptcha_v2' && window.grecaptcha) {
            window.grecaptcha.reset();
        }
        if (form.dataset.captchaProvider === 'turnstile' && window.turnstile) {
            window.turnstile.reset();
        }
        const field = form.querySelector('[data-captcha-token]');
        if (field instanceof HTMLInputElement) {
            field.value = '';
        }
    };

    const refreshCaptcha = () => {
        if (!(captcha instanceof HTMLImageElement)) {
            return;
        }

        const url = new URL(captcha.src, window.location.href);
        url.searchParams.set('refresh', Date.now().toString());
        captcha.src = url.toString();
    };

    refresh?.addEventListener('click', refreshCaptcha);
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submitting || !form.reportValidity()) return;
        submitting = true;
        if (submit instanceof HTMLButtonElement) {
            submit.disabled = true;
        }
        if (status instanceof HTMLElement) {
            status.textContent = '';
        }

        try {
            if (!await prepareCaptcha()) {
                throw new Error('CAPTCHA unavailable');
            }
            const response = await window.FusionFormRequest.fetch(form, form.action, {
                body: () => new FormData(form),
            });
            const result = await response.json();
            if (response.ok && typeof result.redirect === 'string') {
                window.location.assign(result.redirect);
                return;
            }
            if (result.captchaRequired === true && !form.dataset.captchaProvider) {
                window.location.reload();
                return;
            }

            const errors = result.errors && typeof result.errors === 'object'
                ? Object.values(result.errors).filter((message) => typeof message === 'string')
                : [];
            if (status instanceof HTMLElement) {
                status.textContent = errors.join(' ') || form.dataset.unavailable || '';
            }
            resetCaptcha();
        } catch {
            if (status instanceof HTMLElement) {
                status.textContent = form.dataset.unavailable || '';
            }
            resetCaptcha();
        } finally {
            submitting = false;
            if (submit instanceof HTMLButtonElement) {
                submit.disabled = false;
            }
        }
    });
})();
