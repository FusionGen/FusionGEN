'use strict';

document.querySelectorAll('[data-sidebox-status]').forEach((container) => {
    if (!(container instanceof HTMLElement)) {
        return;
    }

    const target = container.querySelector('[data-sidebox-status-content]');
    const error = container.querySelector('[data-sidebox-status-error]');
    const url = container.dataset.refreshUrl || '';
    const interval = Number.parseInt(container.dataset.refreshInterval || '0', 10);
    if (!(target instanceof HTMLElement) || url === '') {
        return;
    }

    const formatUptime = (seconds) => {
        const days = Math.floor(seconds / 86400);
        const hours = Math.floor((seconds % 86400) / 3600);
        const minutes = Math.floor((seconds % 3600) / 60);
        const parts = [];
        if (days > 0) {
            parts.push(`${days}d`);
        }
        if (hours > 0 || days > 0) {
            parts.push(`${hours}h`);
        }
        parts.push(`${minutes}m`, `${seconds % 60}s`);
        return parts.join(' ');
    };

    const uptimeElements = () => target.querySelectorAll('[data-sidebox-status-uptime]');
    const initializeUptime = () => {
        uptimeElements().forEach((element) => {
            const seconds = Number.parseInt(element.dataset.uptimeSeconds || '', 10);
            if (Number.isSafeInteger(seconds) && seconds >= 0) {
                element.dataset.uptimeOrigin = String(Date.now() - seconds * 1000);
            }
        });
    };

    window.setInterval(() => {
        uptimeElements().forEach((element) => {
            const origin = Number.parseInt(element.dataset.uptimeOrigin || '', 10);
            if (Number.isSafeInteger(origin)) {
                element.textContent = formatUptime(Math.max(0, Math.floor((Date.now() - origin) / 1000)));
            }
        });
    }, 1000);

    let refreshing = false;
    const refresh = async () => {
        if (refreshing) {
            return;
        }
        refreshing = true;
        try {
            const response = await fetch(url, {
                cache: 'no-store',
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
            });
            if (!response.ok) {
                throw new Error('Sidebox status request failed.');
            }
            const documentFragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            target.replaceChildren(...documentFragment.body.childNodes);
            initializeUptime();
            target.hidden = false;
            if (error instanceof HTMLElement) {
                error.hidden = true;
            }
        } catch {
            if (target.querySelector('[data-sidebox-status-loading]') instanceof HTMLElement) {
                target.hidden = true;
                if (error instanceof HTMLElement) {
                    error.hidden = false;
                }
            }
        } finally {
            refreshing = false;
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
