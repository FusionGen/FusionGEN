'use strict';

(() => {
    const form = document.querySelector('.example-admin-card form');
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    form.addEventListener('submit', () => {
        const button = form.querySelector('button[type="submit"]');
        if (button instanceof HTMLButtonElement) {
            button.disabled = true;
        }
    });
})();
