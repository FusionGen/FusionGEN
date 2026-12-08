'use strict';

document.querySelectorAll('[data-group-color]').forEach((group) => {
    if (!(group instanceof HTMLElement)) {
        return;
    }

    const color = group.dataset.groupColor || '';
    if (/^#[0-9a-f]{6}$/i.test(color)) {
        group.style.color = color;
    }
});
