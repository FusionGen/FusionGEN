(() => {
    'use strict';

    const root = document.querySelector('[data-unstuck-root]');
    if (!(root instanceof HTMLElement)) {
        return;
    }

    const forms = [...root.querySelectorAll('[data-unstuck-form]')];
    const status = root.querySelector('.unstuck-status');

    const showStatus = (message, ok) => {
        if (!(status instanceof HTMLElement)) {
            return;
        }
        status.textContent = message;
        status.dataset.state = ok ? 'success' : 'error';
    };

    const updateSecurity = (payload) => {
        if (typeof payload.requestKey === 'string') {
            forms.forEach((form) => {
                const input = form.elements.namedItem('request_key');
                if (input instanceof HTMLInputElement) {
                    input.value = payload.requestKey;
                }
            });
        }
        if (typeof payload.csrf !== 'string' || !root.dataset.csrfName) {
            return;
        }
        document.querySelectorAll(`input[name="${CSS.escape(root.dataset.csrfName)}"]`).forEach((input) => {
            if (input instanceof HTMLInputElement) {
                input.value = payload.csrf;
            }
        });
    };

    const confirmAction = async () => {
        if (window.Swal && typeof window.Swal.fire === 'function') {
            const result = await window.Swal.fire({
                title: root.dataset.confirmTitle,
                text: root.dataset.confirmAction,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: root.dataset.confirmTitle,
                cancelButtonText: root.dataset.cancel,
            });

            return result.isConfirmed === true;
        }

        return window.confirm(root.dataset.confirmAction || '');
    };

    root.addEventListener('submit', async (event) => {
        const form = event.target.closest('[data-unstuck-form]');
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        event.preventDefault();
        if (!await confirmAction()) {
            return;
        }

        const button = form.querySelector('button[type="submit"]');
        if (button instanceof HTMLButtonElement) {
            button.disabled = true;
        }
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            const payload = await response.json();
            updateSecurity(payload);
            showStatus(
                typeof payload.message === 'string' ? payload.message : root.dataset.error,
                response.ok && payload.ok === true,
            );
            if (response.ok && payload.ok === true) {
                const balance = root.querySelector('[data-balance-vp]');
                if (balance instanceof HTMLElement) {
                    balance.textContent = String(payload.vp);
                }
            }
        } catch (error) {
            showStatus(root.dataset.error || '', false);
        } finally {
            if (button instanceof HTMLButtonElement) {
                button.disabled = false;
            }
        }
    });
})();
