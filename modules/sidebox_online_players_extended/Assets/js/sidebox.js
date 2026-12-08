'use strict';

document.querySelectorAll('[data-sidebox-online-players-extended]').forEach((container) => {
    if (!(container instanceof HTMLElement)) {
        return;
    }

    const barHeight = Number.parseInt(container.dataset.barHeight || '20', 10);
    if (Number.isSafeInteger(barHeight) && barHeight >= 8 && barHeight <= 100) {
        container.style.setProperty('--sidebox-faction-bar-height', `${barHeight}px`);
    }
    const url = container.dataset.refreshUrl;
    const interval = Number.parseInt(container.dataset.refreshInterval || '0', 10);
    const target = container.querySelector('[data-sidebox-online-players-extended-content]');
    const error = container.querySelector('[data-sidebox-online-players-extended-error]');
    if (
        !url
        || !(target instanceof HTMLElement)
    ) {
        return;
    }

    const refresh = async () => {
        try {
            const response = await fetch(url, {
                cache: 'no-store',
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) {
                throw new Error('Extended status request failed.');
            }
            const parsed = new DOMParser().parseFromString(
                await response.text(),
                'text/html',
            );
            target.replaceChildren(...parsed.body.childNodes);
            target.hidden = false;
            if (error instanceof HTMLElement) {
                error.hidden = true;
            }
        } catch {
            if (target.querySelector('[data-sidebox-online-players-extended-loading]') instanceof HTMLElement) {
                target.hidden = true;
                if (error instanceof HTMLElement) {
                    error.hidden = false;
                }
            }
        }
    };
    refresh();
    if (
        container.dataset.autoRefresh === '1'
        && Number.isSafeInteger(interval)
        && interval >= 5
    ) {
        window.setInterval(refresh, interval * 1000);
    }
});
