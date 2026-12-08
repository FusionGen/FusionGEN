'use strict';

document.addEventListener('DOMContentLoaded', async () => {
    const target = document.querySelector('#item-tooltip');
    if (!(target instanceof HTMLElement) || !target.dataset.tooltipUrl) {
        return;
    }

    try {
        const response = await fetch(target.dataset.tooltipUrl, {
            credentials: 'same-origin',
            headers: {
                Accept: 'text/html',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        if (!response.ok) {
            throw new Error();
        }

        const documentFragment = new DOMParser().parseFromString(
            await response.text(),
            'text/html',
        );
        target.replaceChildren(...documentFragment.body.childNodes);
    } catch {
        target.textContent = '';
    }
});
