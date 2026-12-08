'use strict';

document.querySelectorAll('[data-sidebox-language-picker]').forEach((form) => {
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
            const response = await fetch(form.action, {
                body: new FormData(form, event.submitter),
                credentials: 'same-origin',
                method: 'POST',
            });
            if (response.ok) {
                window.location.reload();
                return;
            }
        } catch {
            // The native form submission below remains the reliable fallback.
        }
        if (event.submitter instanceof HTMLButtonElement) {
            const locale = document.createElement('input');
            locale.type = 'hidden';
            locale.name = event.submitter.name;
            locale.value = event.submitter.value;
            form.append(locale);
        }
        form.submit();
    });
});
