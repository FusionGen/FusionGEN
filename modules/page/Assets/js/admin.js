'use strict';

document.querySelectorAll('[data-page-visibility]').forEach((select) => {
    if (!(select instanceof HTMLSelectElement)) {
        return;
    }

    const form = select.closest('form');
    const access = form?.querySelector('[data-page-access]');
    const input = access?.querySelector('input');
    if (!(access instanceof HTMLElement) || !(input instanceof HTMLInputElement)) {
        return;
    }

    const update = () => {
        const restricted = select.value === 'restricted';
        access.hidden = !restricted;
        input.disabled = !restricted;
        input.required = restricted;
    };
    select.addEventListener('change', update);
    update();
});
