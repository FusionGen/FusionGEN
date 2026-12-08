(() => {
    'use strict';

    document.querySelectorAll('[data-sidebox-visitors]').forEach((container) => {
        if (!(container instanceof HTMLElement)) {
            return;
        }
        const target = container.querySelector('[data-sidebox-visitors-content]');
        const error = container.querySelector('[data-sidebox-visitors-error]');
        const statusUrl = container.dataset.statusUrl;
        const interval = Number.parseInt(container.dataset.refreshInterval || '0', 10);
        let refreshing = false;

        if (!(target instanceof HTMLElement) || !statusUrl) {
            return;
        }

        const refresh = async (details) => {
            if (refreshing) {
                return;
            }
            refreshing = true;
            try {
                const url = new URL(statusUrl, window.location.href);
                url.searchParams.set('details', details ? '1' : '0');
                const response = await fetch(url, {
                    cache: 'no-store',
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!response.ok) {
                    throw new Error('Visitor status request failed.');
                }
                const documentFragment = new DOMParser().parseFromString(
                    await response.text(),
                    'text/html',
                );
                const fragment = documentFragment.querySelector('[data-visitor-fragment]');
                if (!(fragment instanceof HTMLElement)) {
                    throw new Error('Visitor status response is invalid.');
                }
                target.replaceChildren(fragment);
                target.hidden = false;
                if (error instanceof HTMLElement) {
                    error.hidden = true;
                }
            } catch {
                if (target.querySelector('[data-sidebox-visitors-loading]') instanceof HTMLElement) {
                    target.hidden = true;
                    if (error instanceof HTMLElement) {
                        error.hidden = false;
                    }
                }
            } finally {
                refreshing = false;
            }
        };

        container.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }
            const button = event.target.closest('[data-visitors-toggle]');
            if (!(button instanceof HTMLButtonElement) || !container.contains(button)) {
                return;
            }
            refresh(button.dataset.details !== '1');
        });

        refresh(false);
        if (Number.isSafeInteger(interval) && interval >= 15) {
            window.setInterval(() => {
                if (document.visibilityState === 'visible') {
                    const button = container.querySelector('[data-visitors-toggle]');
                    refresh(button instanceof HTMLButtonElement && button.dataset.details === '1');
                }
            }, interval * 1000);
        }
    });
})();
