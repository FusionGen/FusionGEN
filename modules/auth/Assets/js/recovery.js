'use strict';

(() => {
    const form = document.querySelector('#recovery-form');
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const status = document.querySelector('#recovery-status');
    const image = document.querySelector('#recovery-captcha-image');
    const submit = form.querySelector('button[type=submit]');
    let submitting = false;

    const waitForRecaptcha = async () => {
        const deadline = Date.now() + 7000;
        while (!window.grecaptcha && Date.now() < deadline) {
            await new Promise((resolve) => window.setTimeout(resolve, 50));
        }

        return window.grecaptcha || null;
    };

    const refreshImage = (source = '') => {
        if (!(image instanceof HTMLImageElement)) {
            return;
        }
        const url = new URL(source || image.src, window.location.href);
        url.searchParams.set('refresh', Date.now().toString());
        image.src = url.toString();
        const field = form.querySelector('#recovery-captcha');
        if (field instanceof HTMLInputElement) {
            field.value = '';
        }
    };

    const prepareCaptcha = async () => {
        if (form.dataset.captchaProvider === 'fusion_captcha') {
            return window.FusionCaptcha?.prepare(form) || false;
        }
        if (form.dataset.captchaProvider !== 'recaptcha_v3') {
            return true;
        }
        const key = form.dataset.captchaSiteKey || '';
        const action = form.dataset.captchaAction || 'password_recovery';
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

    const resetCaptcha = (source = '') => {
        refreshImage(source);
        if (form.dataset.captchaProvider === 'fusion_captcha') {
            window.FusionCaptcha?.reset(form);
        }
        if (form.dataset.captchaProvider === 'recaptcha_v2' && window.grecaptcha) {
            window.grecaptcha.reset();
        }
        if (form.dataset.captchaProvider === 'turnstile' && window.turnstile) {
            window.turnstile.reset();
        }
    };

    document.querySelector('#recovery-captcha-refresh')?.addEventListener('click', () => refreshImage());
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submitting || !form.reportValidity()) {
            return;
        }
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
            if (status instanceof HTMLElement) {
                const errors = result.errors && typeof result.errors === 'object'
                    ? Object.values(result.errors).filter((value) => typeof value === 'string')
                    : [];
                status.textContent = response.ok
                    ? result.message || ''
                    : errors.join(' ') || form.dataset.unavailable || '';
            }
            if (response.ok && typeof result.mailQueueUrl === 'string') {
                window.FusionFormRequest.fetch(form, result.mailQueueUrl, {
                    body: () => new URLSearchParams(),
                }).catch(() => {});
            }
            resetCaptcha(typeof result.captchaUrl === 'string' ? result.captchaUrl : '');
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
