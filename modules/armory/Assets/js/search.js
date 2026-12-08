'use strict';

(() => {
    const form = document.querySelector('#armory-search');
    const results = document.querySelector('#armory-results');
    const status = document.querySelector('#armory-status');
    if (
        !(form instanceof HTMLFormElement)
        || !(results instanceof HTMLUListElement)
        || !(status instanceof HTMLElement)
    ) {
        return;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const endpoint = form.dataset.url;
        if (!endpoint) {
            status.textContent = form.dataset.unavailable || '';
            return;
        }

        const url = new URL(endpoint, window.location.origin);
        new FormData(form).forEach((value, key) => url.searchParams.set(key, String(value)));
        results.replaceChildren();
        status.textContent = '';

        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) {
                throw new Error();
            }

            const payload = await response.json();
            const rows = Array.isArray(payload.data) ? payload.data : [];
            if (rows.length === 0) {
                status.textContent = form.dataset.empty || '';
                return;
            }

            results.replaceChildren(...rows.map((row) => {
                const item = document.createElement('li');
                const label = row.url
                    ? document.createElement('a')
                    : document.createElement('span');
                if (label instanceof HTMLAnchorElement) {
                    const target = new URL(String(row.url), window.location.origin);
                    if (target.origin === window.location.origin) {
                        label.href = target.href;
                    }
                    if (
                        Number.isSafeInteger(row.classId)
                        && row.classId >= 1
                        && row.classId <= 13
                    ) {
                        label.className = `color-c${row.classId}`;
                    }
                }
                label.textContent = String(row.label || '');
                item.append(label);

                if (row.details) {
                    const details = document.createElement('small');
                    details.textContent = ' — ' + String(row.details);
                    item.append(details);
                }

                return item;
            }));
        } catch {
            status.textContent = form.dataset.unavailable || '';
        }
    });
})();
