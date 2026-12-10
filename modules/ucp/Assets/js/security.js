'use strict';

(() => {
    document.querySelectorAll('form[data-totp-form]').forEach((form) => {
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
            const error = form.querySelector('[data-totp-error]')
                || document.getElementById('ucp-security-error');
            if (button instanceof HTMLButtonElement) {
                button.disabled = true;
            }
            if (error instanceof HTMLElement) {
                error.textContent = '';
            }

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(form),
                });
                const result = await response.json();
                if (!result || typeof result !== 'object' || Array.isArray(result)) throw new Error('invalid_response');
                const csrf = form.querySelector('input[type="hidden"]');
                if (
                    csrf instanceof HTMLInputElement
                    && typeof result.csrfHash === 'string'
                ) {
                    csrf.value = result.csrfHash;
                }
                if (response.ok && typeof result.redirect === 'string') {
                    window.location.assign(result.redirect);
                    return;
                }
                if (error instanceof HTMLElement) {
                    const messages = result.errors && typeof result.errors === 'object'
                        ? Object.values(result.errors).filter(value => typeof value === 'string' && value.trim() !== '') : [];
                    error.textContent = messages.join(' ') || (typeof result.message === 'string' && result.message.trim() !== ''
                        ? result.message : form.dataset.unavailable || '');
                }
            } catch {
                if (error instanceof HTMLElement) {
                    error.textContent = form.dataset.unavailable || '';
                }
            } finally {
                submitting = false;
                if (button instanceof HTMLButtonElement) {
                    button.disabled = false;
                }
            }
        });
    });

    document.querySelectorAll('form[data-session-revoke]').forEach((revokeForm) => {
        if (!(revokeForm instanceof HTMLFormElement)) {
            return;
        }

        revokeForm.addEventListener('submit', async (event) => {
            if (revokeForm.hasAttribute('data-totp-required')) {
                const code = document.getElementById('ucp-session-totp');
                if (!(code instanceof HTMLInputElement) || !/^[0-9]{6}$/.test(code.value.trim())) {
                    event.preventDefault();
                    if (code instanceof HTMLInputElement) {
                        code.reportValidity();
                    }
                    return;
                }
                let field = revokeForm.querySelector('input[name="totp_code"]');
                if (!(field instanceof HTMLInputElement)) {
                    field = document.createElement('input');
                    field.type = 'hidden';
                    field.name = 'totp_code';
                    revokeForm.append(field);
                }
                field.value = code.value.trim();
            }
            const message = revokeForm.dataset.confirm || '';
            if (typeof window.Swal === 'function') {
                event.preventDefault();
                const decision = await window.Swal.fire({
                    icon: 'warning',
                    text: message,
                    showCancelButton: true,
                    confirmButtonText: revokeForm.dataset.confirmLabel || 'OK',
                    cancelButtonText: revokeForm.dataset.cancelLabel || 'Cancel',
                });
                if (decision.isConfirmed) {
                    revokeForm.submit();
                }
                return;
            }

            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
})();
