'use strict';

(() => {
    const form = document.getElementById('register-form');
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    let submitting = false;
    const checkGeneration = {username: 0, email: 0};
    const captchaImage = document.getElementById('register-captcha-image');
    const refreshButton = document.getElementById('register-captcha-refresh');

    const waitForRecaptcha = async () => {
        const deadline = Date.now() + 7000;
        while (!window.grecaptcha && Date.now() < deadline) {
            await new Promise((resolve) => window.setTimeout(resolve, 50));
        }

        return window.grecaptcha || null;
    };

    const refreshCaptcha = (url = '') => {
        if (!(captchaImage instanceof HTMLImageElement)) {
            return;
        }

        const source = url !== '' ? url : captchaImage.src.split('?')[0];
        captchaImage.src = source.includes('?')
            ? source
            : `${source}?v=${Date.now()}`;
        const field = document.getElementById('register-captcha');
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
        const action = form.dataset.captchaAction || 'register';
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

    const resetRemoteCaptcha = () => {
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

    const status = (field, message, valid) => {
        const input = document.getElementById(`register-${field}`);
        const output = document.getElementById(`register-${field}-status`)
            || document.getElementById('register-registration-status');
        if (input instanceof HTMLInputElement) {
            input.setAttribute('aria-invalid', valid ? 'false' : 'true');
        }
        if (output instanceof HTMLElement) {
            output.textContent = message;
            output.dataset.valid = valid ? 'true' : 'false';
        }
    };

    const check = async (field) => {
        const generation = ++checkGeneration[field];
        const input = document.getElementById(`register-${field}`);
        if (!(input instanceof HTMLInputElement) || !input.checkValidity()) {
            return;
        }

        status(field, form.dataset.checking || '', true);
        const value = input.value;

        try {
            const response = await window.FusionFormRequest.fetch(form, form.dataset[`${field}CheckUrl`] || '', {
                body: () => new URLSearchParams({[field]: value}),
            });
            const result = await response.json();
            if (checkGeneration[field] !== generation || input.value !== value) return;
            const available = response.ok && result.available === true;
            status(
                field,
                available
                    ? form.dataset[`${field}Available`] || ''
                    : form.dataset[`${field}Unavailable`] || '',
                available,
            );
        } catch {
            if (checkGeneration[field] === generation && input.value === value) {
                status(field, form.dataset.unavailable || '', false);
            }
        }
    };

    for (const field of ['username', 'email']) {
        document.getElementById(`register-${field}`)?.addEventListener(
            'change',
            () => check(field),
        );
    }

    refreshButton?.addEventListener('click', () => refreshCaptcha());

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submitting || !form.reportValidity()) {
            return;
        }
        submitting = true;

        const globalStatus = document.getElementById('register-registration-status');
        if (globalStatus instanceof HTMLElement) {
            globalStatus.textContent = '';
        }

        const submit = form.querySelector('button[type="submit"]');
        if (submit instanceof HTMLButtonElement) {
            submit.disabled = true;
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

            if (result.errors && typeof result.errors === 'object') {
                for (const [field, message] of Object.entries(result.errors)) {
                    if (typeof message === 'string') {
                        status(field, message, false);
                    }
                }
            }
            if (typeof result.captchaUrl === 'string') {
                refreshCaptcha(result.captchaUrl);
            }
            resetRemoteCaptcha();
        } catch {
            status('registration', form.dataset.unavailable || '', false);
            resetRemoteCaptcha();
        } finally {
            submitting = false;
            if (submit instanceof HTMLButtonElement) {
                submit.disabled = false;
            }
        }
    });
})();
