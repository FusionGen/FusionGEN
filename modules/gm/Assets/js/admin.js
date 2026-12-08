(() => {
    'use strict';

    const alertResult = async (type, message) => {
        if (typeof window.FusionGenAdmin?.alert === 'function') {
            await window.FusionGenAdmin.alert(type, message);

            return;
        }
        window.alert(message);
    };

    const updateCsrf = (root, hash) => {
        const csrfName = root.dataset.csrfName || '';
        if (typeof window.FusionGenAdmin?.updateCsrf === 'function') {
            window.FusionGenAdmin.updateCsrf(csrfName, hash);

            return;
        }
        if (csrfName === '' || typeof hash !== 'string' || hash === '') {
            return;
        }
        document.querySelectorAll(`input[name="${CSS.escape(csrfName)}"]`)
            .forEach((input) => {
                if (input instanceof HTMLInputElement) {
                    input.value = hash;
                }
            });
    };

    const refresh = async (url) => {
        if (typeof window.FusionGenAdmin?.navigate === 'function') {
            await window.FusionGenAdmin.navigate(url);

            return;
        }
        window.location.assign(url);
    };

    const initialize = () => {
        const root = document.querySelector('[data-gm-root]');
        if (!(root instanceof HTMLElement) || root.dataset.gmInitialized === 'yes') {
            return;
        }
        root.dataset.gmInitialized = 'yes';
        root.querySelectorAll('form[data-gm-ajax][data-confirm]').forEach((form) => {
            if (form instanceof HTMLFormElement) {
                form.dataset.confirmManaged = 'module';
            }
        });

        root.addEventListener('submit', async (event) => {
            const target = event.target;
            if (!(target instanceof Element)) {
                return;
            }
            const form = target.closest('form[data-gm-ajax]');
            if (!(form instanceof HTMLFormElement)) {
                return;
            }
            event.preventDefault();
            const confirmation = form.dataset.confirm;
            const action = form.querySelector('input[name="confirm"]')?.value ?? '';
            if (
                confirmation
                && !await window.FusionGenAdmin?.confirmAction(form, action)
            ) {
                return;
            }

            const submitter = event.submitter;
            if (submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement) {
                submitter.disabled = true;
            }
            try {
                const payload = new FormData(form);
                if (
                    (submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement)
                    && submitter.name !== ''
                ) {
                    payload.append(submitter.name, submitter.value);
                }
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: payload,
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                const result = await response.json();
                updateCsrf(root, result.csrf);
                const message = typeof result.message === 'string'
                    ? result.message
                    : (root.dataset.error || '');
                if (!response.ok || result.ok !== true) {
                    await alertResult('error', message);

                    return;
                }

                if (form.dataset.redirect) {
                    await refresh(form.dataset.redirect);
                } else if (form.dataset.reload === '1') {
                    await refresh(window.location.href);
                } else {
                    form.reset();
                }
                await alertResult('success', message);
            } catch (error) {
                await alertResult('error', root.dataset.error || '');
            } finally {
                if (submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement) {
                    submitter.disabled = false;
                }
            }
        });
    };

    initialize();
    document.addEventListener('fusiongen:admin-content-updated', initialize);
})();
