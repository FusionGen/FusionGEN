'use strict';

document.querySelectorAll('[data-sidebox-donation-goal]').forEach((container) => {
    if (!(container instanceof HTMLElement)) {
        return;
    }
    const target = container.querySelector('[data-sidebox-donation-goal-content]');
    const error = container.querySelector('[data-sidebox-donation-goal-error]');
    const url = container.dataset.contentUrl || '';
    if (!(target instanceof HTMLElement) || url === '') {
        return;
    }

    const load = async () => {
        try {
            const response = await fetch(url, {
                cache: 'no-store',
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) {
                throw new Error('Donation goal sidebox request failed.');
            }
            const fragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            target.replaceChildren(...fragment.body.childNodes);
        } catch {
            target.hidden = true;
            if (error instanceof HTMLElement) {
                error.hidden = false;
            }
        }
    };

    load();
});
