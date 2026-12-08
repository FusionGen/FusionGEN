'use strict';

(() => {
    const root = document.querySelector('[data-raf-root]');
    const button = root?.querySelector('[data-raf-copy]');
    const input = root?.querySelector('#raf-referral-url');
    const status = root?.querySelector('[data-raf-copy-status]');
    if (!(root instanceof HTMLElement)
        || !(button instanceof HTMLButtonElement)
        || !(input instanceof HTMLInputElement)
        || !(status instanceof HTMLElement)) {
        return;
    }

    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(input.value);
            status.textContent = root.dataset.copied || '';
        } catch {
            input.select();
            status.textContent = root.dataset.copyFailed || '';
        }
    });
})();
