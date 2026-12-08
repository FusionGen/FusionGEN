'use strict';

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || ! form.classList.contains('vote-form')) {
        return;
    }
    event.preventDefault();
    const popup = window.open('', '_blank');
    if (popup !== null) {
        popup.opener = null;
    }
    const button = form.querySelector('button[type="submit"]');
    if (button instanceof HTMLButtonElement) {
        button.disabled = true;
    }
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(form),
        });
        const result = await response.json();
        const csrf = form.querySelector('input[type="hidden"]');
        if (csrf instanceof HTMLInputElement && typeof result.csrfHash === 'string') {
            csrf.value = result.csrfHash;
        }
        if (response.ok && typeof result.url === 'string') {
            if (popup !== null) {
                popup.location.replace(result.url);
            } else {
                window.location.assign(result.url);
                return;
            }
            window.location.reload();
            return;
        }
        popup?.close();
        const status = document.getElementById('vote-status');
        if (status instanceof HTMLElement) {
            status.textContent = result.errors?.vote || form.dataset.unavailable || '';
        }
    } catch {
        popup?.close();
        const status = document.getElementById('vote-status');
        if (status instanceof HTMLElement) {
            status.textContent = form.dataset.unavailable || '';
        }
    } finally {
        if (button instanceof HTMLButtonElement) {
            button.disabled = false;
        }
    }
});
