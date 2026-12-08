'use strict';

(() => {
    const forms = document.querySelectorAll(
        '#ucp-profile-form, #ucp-password-form, #ucp-delete-account-form',
    );

    const clearErrors = (form) => {
        form.querySelectorAll('[role="alert"]').forEach((element) => {
            element.textContent = '';
        });
    };

    const showErrors = (form, errors) => {
        if (!errors || typeof errors !== 'object') {
            return;
        }
        for (const [field, message] of Object.entries(errors)) {
            const prefix = form.id === 'ucp-delete-account-form'
                ? 'ucp-delete-'
                : 'ucp-';
            const output = document.getElementById(`${prefix}${field}-error`)
                || document.getElementById(`ucp-${field}-error`);
            if (output instanceof HTMLElement && typeof message === 'string') {
                output.textContent = message;
            }
        }
    };

    forms.forEach((form) => {
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        let submitting = false;
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (submitting || !form.reportValidity()) {
                return;
            }
            submitting = true;
            const button = form.querySelector('button[type="submit"]');
            try {
                if (form.id === 'ucp-delete-account-form') {
                    if (window.Swal) {
                        const confirmation = await window.Swal.fire({
                            title: form.dataset.confirmTitle || '',
                            text: form.dataset.confirmText || '',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: form.dataset.confirmButton || '',
                            cancelButtonText: form.dataset.cancel || '',
                            focusCancel: true,
                        });
                        if (!confirmation.isConfirmed) {
                            return;
                        }
                    } else if (!window.confirm(form.dataset.confirmText || '')) {
                        return;
                    }
                }
                clearErrors(form);
                if (button instanceof HTMLButtonElement) {
                    button.disabled = true;
                }
                const action = form.getAttribute('action') || window.location.href;
                const response = await window.FusionFormRequest.fetch(form, action, {
                    body: () => new FormData(form),
                });
                const result = await response.json();
                if (response.ok && typeof result.redirect === 'string') {
                    if (window.Swal && typeof result.message === 'string') {
                        await window.Swal.fire({
                            text: result.message,
                            icon: 'success',
                            confirmButtonText: form.dataset.ok || '',
                        });
                    }
                    window.location.assign(result.redirect);
                    return;
                }
                showErrors(form, result.errors);
            } catch {
                const output = document.getElementById('ucp-global-status');
                if (output instanceof HTMLElement) {
                    output.textContent = form.dataset.unavailable || '';
                }
            } finally {
                submitting = false;
                if (button instanceof HTMLButtonElement) {
                    button.disabled = false;
                }
            }
        });
    });
})();
