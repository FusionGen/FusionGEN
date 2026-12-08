(() => {
    'use strict';

    const scriptLoads = new Map();

    const loadScript = (url) => {
        if (url === '') {
            return Promise.reject(new Error('CAPTCHA client URL is missing.'));
        }
        if (scriptLoads.has(url)) {
            return scriptLoads.get(url);
        }

        const promise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = url;
            script.async = true;
            script.defer = true;
            script.addEventListener('load', resolve, { once: true });
            script.addEventListener('error', reject, { once: true });
            document.head.append(script);
        });
        scriptLoads.set(url, promise);

        return promise;
    };

    const providerUrl = (form) => {
        const provider = form.dataset.captchaProvider || '';
        const locale = encodeURIComponent(form.dataset.captchaLocale || 'en');
        const key = encodeURIComponent(form.dataset.captchaSiteKey || '');
        if (provider === 'fusion_captcha') {
            return form.dataset.captchaClientUrl || '';
        }
        if (provider === 'recaptcha_v2') {
            return `https://www.google.com/recaptcha/api.js?render=explicit&hl=${locale}`;
        }
        if (provider === 'recaptcha_v3' && key !== '') {
            return `https://www.google.com/recaptcha/api.js?render=${key}&hl=${locale}`;
        }
        if (provider === 'turnstile') {
            return 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        }

        return '';
    };

    const loadProvider = async (form) => {
        const provider = form.dataset.captchaProvider || '';
        if (
            provider === ''
            || provider === 'inbuilt'
            || (provider === 'fusion_captcha' && window.FusionCaptcha)
            || (provider.startsWith('recaptcha_') && window.grecaptcha)
            || (provider === 'turnstile' && window.turnstile)
        ) {
            return;
        }

        await loadScript(providerUrl(form));
    };

    const initializeCaptcha = async (form) => {
        const provider = form.dataset.captchaProvider || '';
        if (provider === '' || provider === 'inbuilt') {
            return;
        }

        await loadProvider(form);
        if (provider === 'fusion_captcha') {
            window.FusionCaptcha?.prepare(form);
            return;
        }
        if (provider === 'recaptcha_v2') {
            const element = form.querySelector('[data-sidebox-recaptcha-v2]');
            if (element instanceof HTMLElement && !element.dataset.widgetId && window.grecaptcha) {
                element.dataset.widgetId = String(window.grecaptcha.render(element, {
                    sitekey: form.dataset.captchaSiteKey || '',
                    theme: form.dataset.captchaTheme || 'auto',
                }));
            }
            return;
        }
        if (provider === 'turnstile') {
            const element = form.querySelector('[data-sidebox-turnstile]');
            if (element instanceof HTMLElement && !element.dataset.widgetId && window.turnstile) {
                element.dataset.widgetId = String(window.turnstile.render(element, {
                    sitekey: form.dataset.captchaSiteKey || '',
                    theme: form.dataset.captchaTheme || 'auto',
                    action: form.dataset.captchaAction || 'login',
                }));
            }
        }
    };

    const prepareCaptcha = async (form) => {
        const provider = form.dataset.captchaProvider || '';
        if (provider === '' || provider === 'inbuilt') {
            return true;
        }
        await loadProvider(form);
        if (provider === 'fusion_captcha') {
            return window.FusionCaptcha?.prepare(form) || false;
        }
        if (provider !== 'recaptcha_v3') {
            return true;
        }

        const field = form.querySelector('[data-sidebox-captcha-token]');
        const key = form.dataset.captchaSiteKey || '';
        if (!(field instanceof HTMLInputElement) || key === '' || !window.grecaptcha) {
            return false;
        }

        const token = await Promise.race([
            new Promise((resolve, reject) => {
                window.grecaptcha.ready(() => {
                    window.grecaptcha.execute(key, {
                        action: form.dataset.captchaAction || 'login',
                    }).then(resolve, reject);
                });
            }),
            new Promise((resolve) => window.setTimeout(() => resolve(''), 7000)),
        ]);
        field.value = typeof token === 'string' ? token : '';

        return field.value !== '';
    };

    const resetCaptcha = (form) => {
        const image = form.querySelector('[data-sidebox-captcha-image]');
        if (image instanceof HTMLImageElement) {
            const url = new URL(image.src, window.location.href);
            url.searchParams.set('refresh', Date.now().toString());
            image.src = url.toString();
        }

        const provider = form.dataset.captchaProvider || '';
        if (provider === 'fusion_captcha') {
            window.FusionCaptcha?.reset(form);
        } else if (provider === 'recaptcha_v2' && window.grecaptcha) {
            const widget = form.querySelector('[data-sidebox-recaptcha-v2]')?.dataset.widgetId;
            if (widget !== undefined) {
                window.grecaptcha.reset(Number(widget));
            }
        } else if (provider === 'turnstile' && window.turnstile) {
            const widget = form.querySelector('[data-sidebox-turnstile]')?.dataset.widgetId;
            if (widget !== undefined) {
                window.turnstile.reset(widget);
            }
        }

        const field = form.querySelector('[data-sidebox-captcha-token]');
        if (field instanceof HTMLInputElement) {
            field.value = '';
        }
    };

    const initializeForm = (form, reload) => {
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        let submitting = false;
        const requests = async () => {
            if (!window.FusionFormRequest) {
                const url = new URL('form-request.js', form.dataset.captchaClientUrl);
                url.search = new URL(form.dataset.captchaClientUrl).search;
                if (url.origin !== window.location.origin) throw new Error('cross_origin_client');
                await loadScript(url.href);
            }
            if (!window.FusionFormRequest) throw new Error('client_unavailable');
            return window.FusionFormRequest;
        };
        initializeCaptcha(form).catch(() => {});
        form.querySelector('[data-sidebox-captcha-refresh]')?.addEventListener(
            'click',
            () => resetCaptcha(form),
        );
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (submitting || !form.reportValidity()) return;
            submitting = true;
            const error = form.querySelector('[data-sidebox-login-error]');
            const submit = form.querySelector('button[type="submit"]');
            if (submit instanceof HTMLButtonElement) {
                submit.disabled = true;
            }
            if (error instanceof HTMLElement) {
                error.hidden = true;
                error.textContent = '';
            }

            try {
                if (!await prepareCaptcha(form)) {
                    throw new Error('CAPTCHA is unavailable.');
                }
                const client = await requests();
                const response = await client.fetch(form, form.action, {
                    body: () => new FormData(form, event.submitter),
                });
                const result = await response.json();
                if (response.ok && typeof result.redirect === 'string') {
                    window.location.assign(result.redirect);
                    return;
                }
                if (result.captchaRequired === true && !form.dataset.captchaProvider) {
                    await reload();
                    return;
                }

                const errors = result.errors && typeof result.errors === 'object'
                    ? Object.values(result.errors).filter((message) => typeof message === 'string')
                    : [];
                if (error instanceof HTMLElement) {
                    error.textContent = errors.join(' ') || form.dataset.unavailable || '';
                    error.hidden = false;
                }
                resetCaptcha(form);
            } catch {
                if (error instanceof HTMLElement) {
                    error.textContent = form.dataset.unavailable || '';
                    error.hidden = false;
                }
                resetCaptcha(form);
            } finally {
                submitting = false;
                if (submit instanceof HTMLButtonElement) {
                    submit.disabled = false;
                }
            }
        });
    };

    document.querySelectorAll('[data-sidebox-info-login]').forEach((container) => {
        if (!(container instanceof HTMLElement)) {
            return;
        }

        const target = container.querySelector('[data-sidebox-info-login-content]');
        const error = container.querySelector('[data-sidebox-info-login-error]');
        const url = container.dataset.contentUrl || '';
        if (!(target instanceof HTMLElement) || url === '') {
            return;
        }

        const load = async () => {
            try {
                const response = await fetch(url, {
                    cache: 'no-store',
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!response.ok) {
                    throw new Error('Account sidebox request failed.');
                }
                const fragment = new DOMParser().parseFromString(await response.text(), 'text/html');
                target.replaceChildren(...fragment.body.childNodes);
                target.hidden = false;
                if (error instanceof HTMLElement) {
                    error.hidden = true;
                }
                target.querySelectorAll('.sidebox-info-login__form').forEach(
                    (form) => initializeForm(form, load),
                );
            } catch {
                target.hidden = true;
                if (error instanceof HTMLElement) {
                    error.hidden = false;
                }
            }
        };

        load();
    });
})();
