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
        let shown = 0;
        if (!errors || typeof errors !== 'object') {
            return shown;
        }
        for (const [field, message] of Object.entries(errors)) {
            const prefix = form.id === 'ucp-delete-account-form'
                ? 'ucp-delete-'
                : 'ucp-';
            const output = document.getElementById(`${prefix}${field}-error`)
                || document.getElementById(`ucp-${field}-error`);
            if (output instanceof HTMLElement && typeof message === 'string' && message.trim() !== '') {
                output.textContent = message;
                shown++;
            }
        }
        return shown;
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
                const status = document.getElementById('ucp-global-status');
                if (status instanceof HTMLElement) status.textContent = '';
                if (button instanceof HTMLButtonElement) {
                    button.disabled = true;
                }
                const action = form.getAttribute('action') || window.location.href;
                const response = await window.FusionFormRequest.fetch(form, action, {
                    body: () => new FormData(form),
                });
                const result = await response.json();
                if (!result || typeof result !== 'object' || Array.isArray(result)) throw new Error('invalid_response');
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
                const shown = showErrors(form, result.errors);
                if (shown === 0 && status instanceof HTMLElement) {
                    const messages = result.errors && typeof result.errors === 'object'
                        ? Object.values(result.errors).filter(value => typeof value === 'string' && value.trim() !== '') : [];
                    status.textContent = typeof result.message === 'string' && result.message.trim() !== ''
                        ? result.message : messages.join(' ') || form.dataset.unavailable || '';
                    status.setAttribute('role', 'alert');
                }
            } catch {
                const output = document.getElementById('ucp-global-status');
                if (output instanceof HTMLElement) {
                    output.textContent = form.dataset.unavailable || '';
                    output.setAttribute('role', 'alert');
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
