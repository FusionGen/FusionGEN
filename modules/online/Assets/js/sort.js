'use strict';

(() => {
    const initializeSorting = (container) => {
        container.querySelectorAll('[data-online-table]').forEach((table) => {
            if (!(table instanceof HTMLTableElement)) {
                return;
            }

            const directions = new Map();
            table.querySelectorAll('[data-sort]').forEach((button) => {
                button.addEventListener('click', () => {
                    const key = button.dataset.sort;
                    const column = key === 'name' ? 0 : key === 'level' ? 3 : 4;
                    const tbody = table.tBodies.item(0);
                    if (!tbody) {
                        return;
                    }

                    const ascending = directions.get(key) !== true;
                    const rows = Array.from(tbody.rows);
                    rows.sort((left, right) => {
                        const leftValue = left.cells.item(column)?.dataset.sortValue?.trim() ?? '';
                        const rightValue = right.cells.item(column)?.dataset.sortValue?.trim() ?? '';
                        const comparison = key === 'level'
                            ? Number(leftValue) - Number(rightValue)
                            : leftValue.localeCompare(rightValue, document.documentElement.lang);

                        return ascending ? comparison : -comparison;
                    });
                    rows.forEach((row) => tbody.append(row));
                    directions.set(key, ascending);
                });
            });
        });
    };

    const showFailure = (target) => {
        const message = document.createElement('p');
        message.className = 'alert alert-danger';
        message.setAttribute('role', 'alert');
        message.textContent = target.dataset.loadFailed || '';
        target.replaceChildren(message);
    };

    const load = async (target) => {
        const url = target.dataset.contentUrl || '';
        if (url === '') {
            showFailure(target);
            return;
        }

        const controller = new AbortController();
        let timedOut = false;
        const timeout = window.setTimeout(() => {
            timedOut = true;
            controller.abort();
        }, 5000);

        try {
            const response = await fetch(url, {
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                signal: controller.signal,
            });
            if (response.redirected) {
                window.location.assign(response.url);
                return;
            }
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const fragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            target.replaceChildren(...fragment.body.childNodes);
            initializeSorting(target);
        } catch (error) {
            if (timedOut || !(error instanceof DOMException && error.name === 'AbortError')) {
                showFailure(target);
            }
        } finally {
            window.clearTimeout(timeout);
        }
    };

    const targets = document.querySelectorAll('[data-online-realm]');
    if (targets.length === 0) {
        initializeSorting(document);
        return;
    }

    targets.forEach((target) => {
        if (target instanceof HTMLElement) {
            load(target);
        }
    });
})();
