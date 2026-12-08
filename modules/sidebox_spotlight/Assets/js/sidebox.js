(() => {
    'use strict';

    const initializeSpotlight = (container) => {
        if (!(container instanceof HTMLElement)) {
            return;
        }

        const items = Array.from(container.querySelectorAll('[data-spotlight-item]'));
        const buttons = Array.from(container.querySelectorAll('[data-spotlight-target]'));
        if (items.length < 2 || buttons.length !== items.length) {
            return;
        }

        let active = Math.max(0, items.findIndex((item) => !item.hidden));
        let timer = 0;
        let paused = false;
        const seconds = Number(container.dataset.rotationSeconds ?? '0');
        const rotationMilliseconds = Number.isInteger(seconds) && seconds >= 1 && seconds <= 300
            ? seconds * 1000
            : 0;
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        const activate = (index) => {
            if (!Number.isInteger(index) || index < 0 || index >= items.length) {
                return;
            }
            items.forEach((item, itemIndex) => {
                const selected = itemIndex === index;
                item.hidden = !selected;
                item.classList.toggle('is-active', selected);
                item.setAttribute('aria-hidden', selected ? 'false' : 'true');
                buttons[itemIndex]?.classList.toggle('is-active', selected);
                buttons[itemIndex]?.setAttribute('aria-pressed', selected ? 'true' : 'false');
            });
            active = index;
        };
        const stop = () => {
            if (timer !== 0) {
                window.clearInterval(timer);
                timer = 0;
            }
        };
        const start = () => {
            stop();
            if (rotationMilliseconds === 0 || reducedMotion || paused || document.hidden) {
                return;
            }
            timer = window.setInterval(() => activate((active + 1) % items.length), rotationMilliseconds);
        };

        buttons.forEach((button) => {
            button.addEventListener('click', () => {
                const index = Number(button.dataset.spotlightTarget ?? '-1');
                activate(index);
                start();
            });
        });
        container.addEventListener('mouseenter', () => {
            paused = true;
            stop();
        });
        container.addEventListener('mouseleave', () => {
            paused = false;
            start();
        });
        container.addEventListener('focusin', () => {
            paused = true;
            stop();
        });
        container.addEventListener('focusout', (event) => {
            if (event.relatedTarget instanceof Node && container.contains(event.relatedTarget)) {
                return;
            }
            paused = false;
            start();
        });
        document.addEventListener('visibilitychange', start);

        activate(active);
        start();
    };

    document.querySelectorAll('[data-sidebox-spotlight-loader]').forEach((loader) => {
        if (!(loader instanceof HTMLElement)) {
            return;
        }

        const target = loader.querySelector('[data-sidebox-spotlight-content]');
        const error = loader.querySelector('[data-sidebox-spotlight-error]');
        const url = loader.dataset.contentUrl || '';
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
                    throw new Error('Spotlight sidebox request failed.');
                }
                const fragment = new DOMParser().parseFromString(await response.text(), 'text/html');
                target.replaceChildren(...fragment.body.childNodes);
                target.querySelectorAll('[data-spotlight]').forEach(initializeSpotlight);
            } catch {
                target.hidden = true;
                if (error instanceof HTMLElement) {
                    error.hidden = false;
                }
            }
        };

        load();
    });
})();
