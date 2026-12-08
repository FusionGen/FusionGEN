'use strict';

(() => {
    const tooltip = document.createElement('div');
    tooltip.id = 'fusion_tooltip';
    tooltip.hidden = true;
    tooltip.setAttribute('role', 'tooltip');
    document.body.append(tooltip);

    const cache = new Map();
    let controller = null;
    let active = null;

    const sameOriginUrl = (value) => {
        try {
            const url = new URL(value, window.location.href);

            return url.origin === window.location.origin ? url.href : '';
        } catch {
            return '';
        }
    };

    const tooltipUrl = (trigger) => {
        if (!(trigger instanceof HTMLElement)) {
            return '';
        }
        if (trigger.dataset.characterTooltipUrl) {
            return sameOriginUrl(trigger.dataset.characterTooltipUrl);
        }
        if (trigger.dataset.itemTooltipUrl) {
            return sameOriginUrl(trigger.dataset.itemTooltipUrl);
        }
        if (!(trigger instanceof HTMLAnchorElement)) {
            return '';
        }

        let url;
        try {
            url = new URL(trigger.href, window.location.href);
        } catch {
            return '';
        }
        if (url.origin !== window.location.origin) {
            return '';
        }

        const match = url.pathname.match(/^(.*\/)?character\/(\d+)\/([^/]+)\/?$/);
        if (!match) {
            return '';
        }

        const prefix = match[1] || '/';
        return `${url.origin}${prefix}character-tooltip/${match[2]}/${match[3]}`;
    };

    const triggerFor = (target) => target instanceof Element
        ? target.closest('[data-character-tooltip-url], [data-item-tooltip-url], a')
        : null;

    const position = (x, y) => {
        const offset = 18;
        const left = Math.min(x + offset, window.innerWidth - tooltip.offsetWidth - offset);
        const top = Math.min(y + offset, window.innerHeight - tooltip.offsetHeight - offset);
        tooltip.style.left = `${Math.max(offset, left)}px`;
        tooltip.style.top = `${Math.max(offset, top)}px`;
    };

    const hide = () => {
        controller?.abort();
        controller = null;
        active = null;
        tooltip.hidden = true;
        tooltip.replaceChildren();
    };

    const show = async (trigger, x, y) => {
        const url = tooltipUrl(trigger);
        if (!url) {
            return;
        }

        active = trigger;
        tooltip.hidden = false;
        position(x, y);
        if (cache.has(url)) {
            tooltip.replaceChildren(cache.get(url).cloneNode(true));
            position(x, y);
            return;
        }

        controller?.abort();
        controller = new AbortController();
        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                signal: controller.signal,
            });
            if (!response.ok || active !== trigger) {
                hide();
                return;
            }

            const fragment = document.createRange().createContextualFragment(await response.text());
            cache.set(url, fragment.cloneNode(true));
            tooltip.replaceChildren(fragment);
            position(x, y);
        } catch (error) {
            if (error.name !== 'AbortError') {
                hide();
            }
        }
    };

    document.addEventListener('pointerover', (event) => {
        const trigger = triggerFor(event.target);
        if (trigger instanceof HTMLElement && tooltipUrl(trigger)) {
            void show(trigger, event.clientX, event.clientY);
        }
    });
    document.addEventListener('pointermove', (event) => {
        if (!tooltip.hidden) {
            position(event.clientX, event.clientY);
        }
    });
    document.addEventListener('pointerout', (event) => {
        const trigger = triggerFor(event.target);
        if (
            trigger instanceof HTMLElement
            && trigger === active
            && !(event.relatedTarget instanceof Node && trigger.contains(event.relatedTarget))
        ) {
            hide();
        }
    });
    document.addEventListener('focusin', (event) => {
        const trigger = triggerFor(event.target);
        if (trigger instanceof HTMLElement && tooltipUrl(trigger)) {
            const rect = trigger.getBoundingClientRect();
            void show(trigger, rect.right, rect.top);
        }
    });
    document.addEventListener('focusout', (event) => {
        const trigger = triggerFor(event.target);
        if (
            trigger instanceof HTMLElement
            && trigger === active
            && !(event.relatedTarget instanceof Node && trigger.contains(event.relatedTarget))
        ) {
            hide();
        }
    });
})();
