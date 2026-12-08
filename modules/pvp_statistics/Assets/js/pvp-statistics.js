'use strict';

(() => {
    const target = document.querySelector('[data-pvp-statistics]');
    if (!(target instanceof HTMLElement)) {
        return;
    }

    let request = null;

    const showFailure = () => {
        const message = document.createElement('p');
        message.className = 'alert alert-danger';
        message.setAttribute('role', 'alert');
        message.textContent = target.dataset.loadFailed || '';
        target.replaceChildren(message);
    };

    const load = async (url) => {
        if (typeof url !== 'string' || url === '') {
            showFailure();
            return;
        }

        request?.abort();
        request = new AbortController();
        const controller = request;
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
        } catch (error) {
            if (timedOut || !(error instanceof DOMException && error.name === 'AbortError')) {
                showFailure();
            }
        } finally {
            window.clearTimeout(timeout);
        }
    };

    document.querySelectorAll('[data-pvp-realm-link]').forEach((link) => {
        if (!(link instanceof HTMLAnchorElement)) {
            return;
        }

        link.addEventListener('click', (event) => {
            event.preventDefault();
            document.querySelectorAll('[data-pvp-realm-link]').forEach((item) => {
                item.classList.toggle('active', item === link);
            });
            const select = document.querySelector('[data-pvp-realm-select]');
            if (select instanceof HTMLSelectElement) {
                select.value = link.href;
            }
            window.history.replaceState({}, '', link.href);
            load(link.dataset.contentUrl || '');
        });
    });

    document.querySelectorAll('[data-pvp-realm-select]').forEach((select) => {
        if (!(select instanceof HTMLSelectElement)) {
            return;
        }

        select.addEventListener('change', () => {
            const option = select.selectedOptions[0];
            if (!(option instanceof HTMLOptionElement) || option.value === '') {
                return;
            }

            document.querySelectorAll('[data-pvp-realm-link]').forEach((link) => {
                link.classList.toggle('active', link instanceof HTMLAnchorElement && link.href === option.value);
            });
            window.history.replaceState({}, '', option.value);
            load(option.dataset.contentUrl || '');
        });
    });

    load(target.dataset.contentUrl || '');
})();
