'use strict';

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('[data-changelog-form]')) {
        return;
    }

    event.preventDefault();
    const submit = form.querySelector('button[type="submit"]');
    const error = document.querySelector('[data-changelog-error]');
    if (submit instanceof HTMLButtonElement) {
        submit.disabled = true;
    }
    try {
        const response = await fetch(form.action, {
            body: new FormData(form, event.submitter),
            credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            method: 'POST',
        });
        if (!response.ok) {
            if (error instanceof HTMLElement) {
                error.textContent = await response.text();
                error.hidden = false;
            }
            return;
        }
        const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
        const replacement = parsed.querySelector('.changelog-page');
        const current = document.querySelector('.changelog-page');
        if (replacement instanceof HTMLElement && current instanceof HTMLElement) {
            current.replaceWith(replacement);
            return;
        }
        window.location.assign(response.url);
    } catch {
        form.submit();
    } finally {
        if (submit instanceof HTMLButtonElement) {
            submit.disabled = false;
        }
    }
});
