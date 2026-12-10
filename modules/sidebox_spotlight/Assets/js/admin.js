(() => {
    'use strict';

    const updateCsrf = (name, hash) => {
        if (typeof name !== 'string' || typeof hash !== 'string' || name === '' || hash === '') {
            return;
        }
        document.querySelectorAll('[data-csrf]').forEach((input) => {
            if (input instanceof HTMLInputElement) {
                input.name = name;
                input.value = hash;
            }
        });
    };
    const alertResult = async (type, message) => {
        if (typeof window.FusionGenAdmin?.alert === 'function') {
            await window.FusionGenAdmin.alert(type, message);

            return;
        }
        window.alert(message);
    };

    const initialize = () => {
        document.querySelectorAll('[data-spotlight-move]').forEach((form) => {
            if (
                !(form instanceof HTMLFormElement)
                || form.dataset.spotlightInitialized === 'yes'
            ) {
                return;
            }
            form.dataset.spotlightInitialized = 'yes';
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const button = form.querySelector('button[type="submit"]');
                const direction = form.querySelector('input[name="direction"]')?.value ?? '';
                const row = form.closest('[data-spotlight-row]');
                const target = direction === 'up'
                    ? row?.previousElementSibling
                    : row?.nextElementSibling;
                if (
                    !(button instanceof HTMLButtonElement)
                    || !(row instanceof HTMLTableRowElement)
                ) {
                    return;
                }
                if (!(target instanceof HTMLTableRowElement)) {
                    return;
                }

                button.disabled = true;
                try {
                    const action = new URL(form.action, window.location.href);
                    if (action.origin !== window.location.origin) {
                        throw new Error('');
                    }
                    const response = await fetch(action.href, {
                        method: 'POST',
                        body: new FormData(form),
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    const payload = await response.json();
                    updateCsrf(payload.csrfName, payload.csrfHash);
                    if (!response.ok || payload.ok !== true) {
                        throw new Error(typeof payload.message === 'string' ? payload.message : '');
                    }
                    if (direction === 'up') {
                        target.before(row);
                    } else {
                        target.after(row);
                    }
                    await alertResult(
                        'success',
                        document.body.dataset.actionSucceeded || '',
                    );
                } catch (error) {
                    const container = form.closest('[data-spotlight-admin]');
                    const fallback = container?.dataset.moveFailed ?? '';
                    await alertResult(
                        'error',
                        error instanceof Error && !(error instanceof SyntaxError) && !(error instanceof TypeError) && error.message !== '' ? error.message : fallback,
                    );
                } finally {
                    button.disabled = false;
                }
            });
        });
    };

    initialize();
    document.addEventListener('fusiongen:admin-content-updated', initialize);
})();
