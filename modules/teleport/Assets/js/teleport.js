(() => {
    'use strict';

    const root = document.querySelector('[data-teleport-root]');
    if (!root) {
        return;
    }
    const forms = [...root.querySelectorAll('[data-teleport-form]')];
    const tabs = [...root.querySelectorAll('[data-teleport-tab]')];
    const panels = [...root.querySelectorAll('[data-teleport-panel]')];
    const status = root.querySelector('.teleport-status');
    const selectCharacter = root.querySelector('[data-select-character]');
    const noMatchingLocation = root.querySelector('[data-no-matching-location]');
    let selected = null;

    const show = (message, ok) => {
        status.textContent = message;
        status.dataset.state = ok ? 'success' : 'error';
    };
    const updateSecurity = (payload) => {
        if (typeof payload.requestKey === 'string') {
            forms.forEach((form) => {
                form.elements.request_key.value = payload.requestKey;
            });
        }
        const csrfName = root.dataset.csrfName;
        if (typeof payload.csrf === 'string' && csrfName) {
            document.querySelectorAll(`input[name="${CSS.escape(csrfName)}"]`).forEach((input) => {
                input.value = payload.csrf;
            });
        }
    };
    const activateTab = (targetId) => {
        tabs.forEach((tab) => {
            const active = !tab.hidden && tab.dataset.teleportTab === targetId;
            tab.classList.toggle('active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.tabIndex = active ? 0 : -1;
        });
        panels.forEach((panel) => {
            panel.hidden = panel.id !== targetId || panel.dataset.available !== 'true';
        });
    };
    const filterLocations = () => {
        let visibleCount = 0;
        panels.forEach((panel) => {
            let panelCount = 0;
            panel.querySelectorAll('[data-teleport-form]').forEach((form) => {
                const realmMatches = selected && form.dataset.realm === selected.dataset.realm;
                const factionMatches = selected && (
                    form.dataset.faction === '0' || form.dataset.faction === selected.dataset.faction
                );
                const visible = Boolean(realmMatches && factionMatches);
                const levelTooLow = visible
                    && Number(selected.dataset.level) < Number(form.dataset.requiredLevel || 0);
                panelCount += visible ? 1 : 0;
                visibleCount += visible ? 1 : 0;
                form.hidden = !visible;
                form.querySelector('button').disabled = !visible || levelTooLow;
                form.elements.guid.value = visible ? selected.value : '';
                const warning = form.querySelector('[data-level-warning]');
                if (warning instanceof HTMLElement) {
                    warning.hidden = !levelTooLow;
                }
            });
            panel.dataset.available = panelCount > 0 ? 'true' : 'false';
            const tab = tabs.find((candidate) => candidate.dataset.teleportTab === panel.id);
            if (tab instanceof HTMLButtonElement) {
                tab.hidden = panelCount === 0;
            }
        });
        const active = tabs.find((tab) => tab.classList.contains('active') && !tab.hidden);
        const first = tabs.find((tab) => !tab.hidden);
        activateTab((active || first)?.dataset.teleportTab || '');
        if (noMatchingLocation instanceof HTMLElement) {
            noMatchingLocation.hidden = !selected || visibleCount > 0;
        }
        if (selectCharacter instanceof HTMLElement) {
            selectCharacter.hidden = Boolean(selected);
        }
    };

    root.addEventListener('click', (event) => {
        const tab = event.target.closest('[data-teleport-tab]');
        if (!(tab instanceof HTMLButtonElement) || tab.hidden) {
            return;
        }
        activateTab(tab.dataset.teleportTab || '');
    });

    root.addEventListener('change', (event) => {
        if (!event.target.matches('[data-character]')) {
            return;
        }
        selected = event.target;
        filterLocations();
    });

    root.addEventListener('submit', async (event) => {
        const form = event.target.closest('[data-teleport-form]');
        if (!form) {
            return;
        }
        event.preventDefault();
        const button = form.querySelector('button');
        button.disabled = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            const payload = await response.json();
            updateSecurity(payload);
            show(payload.message || root.dataset.error, response.ok && payload.ok === true);
            if (response.ok && payload.ok === true) {
                root.querySelector('[data-balance-vp]').textContent = payload.vp;
                root.querySelector('[data-balance-dp]').textContent = payload.dp;
                selected.dataset.gold = payload.gold;
                const gold = root.querySelector(`[data-character-gold="${CSS.escape(selected.value)}"]`);
                if (gold) {
                    gold.textContent = payload.gold;
                }
            }
        } catch (error) {
            show(root.dataset.error, false);
        } finally {
            filterLocations();
        }
    });

    filterLocations();
})();
