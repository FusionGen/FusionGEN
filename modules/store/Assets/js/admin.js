'use strict';

(() => {
    const updateCsrf = (name, hash) => {
        if (typeof name !== 'string' || typeof hash !== 'string' || name === '' || hash === '') {
            return;
        }
        document.querySelectorAll('[data-store-csrf]').forEach((input) => {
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

    const refreshContent = async (url) => {
        const target = new URL(url, window.location.href);
        if (target.origin !== window.location.origin) {
            throw new Error('');
        }
        if (typeof window.FusionGenAdmin?.navigate === 'function') {
            await window.FusionGenAdmin.navigate(target.href);

            return;
        }
        const response = await fetch(target.href, {
            credentials: 'same-origin',
            headers: {
                Accept: 'text/html',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        if (!response.ok) {
            throw new Error('');
        }
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const currentWorkspace = document.querySelector('.admin-workspace');
        const nextWorkspace = page.querySelector('.admin-workspace');
        if (!(currentWorkspace instanceof HTMLElement) || !(nextWorkspace instanceof HTMLElement)) {
            throw new Error('');
        }
        nextWorkspace.querySelectorAll('.admin-status').forEach((notice) => notice.remove());
        currentWorkspace.replaceChildren(...Array.from(nextWorkspace.childNodes));
        document.title = page.title;
        window.history.replaceState({}, '', target.href);
        document.dispatchEvent(new CustomEvent('fusiongen:admin-content-updated'));
    };

    const initialize = () => {
        document.querySelectorAll('form[data-store-confirm]').forEach((form) => {
            if (form instanceof HTMLFormElement) {
                form.dataset.confirmManaged = 'module';
            }
        });

        const form = document.querySelector('[data-store-item-form]');
        if (!(form instanceof HTMLFormElement) || form.dataset.storeInitialized === 'yes') {
            return;
        }
        form.dataset.storeInitialized = 'yes';
        const type = form.querySelector('[data-store-type]');
        if (!(type instanceof HTMLSelectElement)) {
            return;
        }

        const update = () => {
            const selectedType = type.value.startsWith('query_') ? 'query' : type.value;
            form.querySelectorAll('[data-product-fields]').forEach((fields) => {
                if (!(fields instanceof HTMLFieldSetElement)) {
                    return;
                }
                fields.hidden = fields.dataset.productFields !== selectedType;
                fields.querySelectorAll('input, textarea, select').forEach((control) => {
                    if (
                        control instanceof HTMLInputElement
                        || control instanceof HTMLTextAreaElement
                        || control instanceof HTMLSelectElement
                    ) {
                        control.disabled = fields.hidden;
                    }
                });
            });
        };

        type.addEventListener('change', update);
        update();
    };

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-store-ajax]')) {
            return;
        }
        event.preventDefault();
        if (form.dataset.storeSubmitting === 'yes') {
            return;
        }

        const confirmation = form.dataset.storeConfirm || '';
        if (
            confirmation !== ''
            && (
                typeof window.FusionGenAdmin?.confirmAction !== 'function'
                || !await window.FusionGenAdmin.confirmAction(form, confirmation)
            )
        ) {
            return;
        }

        const action = new URL(form.action, window.location.href);
        if (action.origin !== window.location.origin) {
            return;
        }
        const submitter = event.submitter;
        if (submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement) {
            submitter.disabled = true;
        }
        form.dataset.storeSubmitting = 'yes';
        try {
            const payload = new FormData(form);
            if (
                (submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement)
                && submitter.name !== ''
            ) {
                payload.append(submitter.name, submitter.value);
            }
            const response = await fetch(action.href, {
                method: 'POST',
                body: payload,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const result = await response.json();
            updateCsrf(result.csrfName, result.csrfHash);
            if (!response.ok || result.ok !== true) {
                throw new Error(typeof result.message === 'string' ? result.message : '');
            }
            if (typeof result.redirect === 'string' && result.redirect !== '') {
                await refreshContent(result.redirect);
            }
            await alertResult('success', typeof result.message === 'string' ? result.message : '');
        } catch (error) {
            const fallback = form.dataset.requestFailed || '';
            await alertResult(
                'error',
                error instanceof Error && !(error instanceof SyntaxError) && !(error instanceof TypeError) && error.message !== '' ? error.message : fallback,
            );
        } finally {
            form.dataset.storeSubmitting = 'no';
            if (submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement) {
                submitter.disabled = false;
            }
        }
    });

    document.addEventListener('DOMContentLoaded', initialize);
    document.addEventListener('fusiongen:admin-content-updated', initialize);
})();
