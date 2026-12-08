(() => {
    'use strict';

    const root = document.querySelector('[data-levelup-root]');
    if (!(root instanceof HTMLElement)) {
        return;
    }

    const forms = [...root.querySelectorAll('[data-levelup-form]')];
    const status = root.querySelector('.levelup-status');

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

    const confirmPurchase = async () => {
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

    const applyResult = (form, payload) => {
        const balance = root.querySelector('[data-balance-dp]');
        if (balance instanceof HTMLElement) {
            balance.textContent = String(payload.dp);
        }
        const level = form.querySelector('[data-character-level]');
        if (level instanceof HTMLElement) {
            level.textContent = String(payload.level);
        }
        const select = form.querySelector('[data-level-plan]');
        if (!(select instanceof HTMLSelectElement)) {
            return;
        }
        [...select.options].forEach((option) => {
            if (Number.parseInt(option.value, 10) <= payload.level) {
                option.remove();
            }
        });
        if (select.options.length > 0) {
            return;
        }
        const label = select.closest('label');
        const button = form.querySelector('button[type="submit"]');
        label?.remove();
        button?.remove();
        const maximum = document.createElement('p');
        maximum.className = 'levelup-maximum';
        maximum.textContent = root.dataset.maximumReached || '';
        form.append(maximum);
    };

    root.addEventListener('submit', async (event) => {
        const target = event.target;
        if (!(target instanceof HTMLFormElement) || !target.matches('[data-levelup-form]')) {
            return;
        }
        event.preventDefault();
        if (!await confirmPurchase()) {
            return;
        }

        const button = target.querySelector('button[type="submit"]');
        if (button instanceof HTMLButtonElement) {
            button.disabled = true;
        }
        try {
            const response = await fetch(target.action, {
                method: 'POST',
                body: new FormData(target),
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
                applyResult(target, payload);
            }
        } catch (error) {
            showStatus(root.dataset.error || '', false);
        } finally {
            if (button instanceof HTMLButtonElement && button.isConnected) {
                button.disabled = false;
            }
        }
    });
})();
