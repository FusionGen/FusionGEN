'use strict';

(() => {
    const tabs = document.querySelector('.ucp-security-tabs');
    if (tabs) {
        const panels = Array.from(tabs.parentElement.querySelectorAll('[data-security-panel]'));
        const buttons = panels.map((panel, index) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.id = panel.id + '-tab';
            button.textContent = panel.dataset.securityPanel;
            button.setAttribute('role', 'tab');
            button.setAttribute('aria-controls', panel.id);
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', button.id);
            panel.tabIndex = 0;
            // Keep the selected panel across ordinary POST/redirect and session revocations.
            panel.querySelectorAll('form:not([data-totp-form])').forEach((form) => {
                form.action = form.action.split('#')[0] + '#' + panel.id;
            });
            button.addEventListener('click', () => select(index));
            button.addEventListener('keydown', (event) => {
                const next = {
                    ArrowLeft: (index + panels.length - 1) % panels.length,
                    ArrowRight: (index + 1) % panels.length,
                    Home: 0,
                    End: panels.length - 1,
                }[event.key];
                if (!Number.isInteger(next)) return;
                event.preventDefault();
                select(next);
                buttons[next].focus();
            });
            tabs.append(button);
            return button;
        });

        function select(index) {
            panels.forEach((panel, i) => {
                panel.hidden = i !== index;
                buttons[i].tabIndex = i === index ? 0 : -1;
                buttons[i].setAttribute('aria-selected', String(i === index));
            });
            const url = new URL(location.href);
            url.hash = panels[index].id;
            if (location.hash !== url.hash) history.replaceState(history.state, '', url);
        }

        function fromHash() {
            select(Math.max(0, panels.findIndex(panel => '#' + panel.id === location.hash)));
        }

        fromHash();
        tabs.hidden = false;
        window.addEventListener('hashchange', fromHash);
    }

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
                    const target = new URL(result.redirect, location.href);
                    if (target.pathname === location.pathname) target.hash = 'security-2fa';
                    window.location.assign(target.href);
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
