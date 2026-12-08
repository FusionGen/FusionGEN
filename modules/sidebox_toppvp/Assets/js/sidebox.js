'use strict';

document.querySelectorAll('[data-sidebox-toppvp]').forEach((container) => {
    if (!(container instanceof HTMLElement)) {
        return;
    }

    const realms = Array.from(container.querySelectorAll('[data-toppvp-realm]'));
    const position = container.querySelector('[data-toppvp-position]');
    let current = 0;

    const showState = (realm, state) => {
        ['loading', 'players', 'empty', 'error'].forEach((name) => {
            const element = realm.querySelector(`[data-toppvp-${name}]`);
            if (element instanceof HTMLElement) {
                element.hidden = name !== state;
            }
        });
    };

    const playerRow = (player) => {
        if (
            typeof player !== 'object'
            || player === null
            || !Number.isSafeInteger(player.rank)
            || player.rank < 1
            || typeof player.name !== 'string'
            || player.name.length === 0
            || player.name.length > 64
            || !Number.isSafeInteger(player.classId)
            || player.classId < 1
            || player.classId > 13
            || !Number.isSafeInteger(player.kills)
            || player.kills < 1
            || typeof player.url !== 'string'
        ) {
            return null;
        }

        const url = new URL(player.url, window.location.origin);
        if (url.origin !== window.location.origin) {
            return null;
        }

        const row = document.createElement('li');
        const rank = document.createElement('span');
        const profile = document.createElement('a');
        const kills = document.createElement('span');
        rank.className = 'sidebox-toppvp__rank';
        rank.textContent = String(player.rank);
        profile.href = url.href;
        profile.className = `color-c${player.classId}`;
        profile.textContent = player.name;
        kills.className = 'sidebox-toppvp__kills';
        kills.textContent = `${player.kills} ${container.dataset.toppvpKills ?? ''}`.trim();
        row.append(rank, profile, kills);

        return row;
    };

    const load = async (realm) => {
        if (!(realm instanceof HTMLElement) || realm.dataset.toppvpState === 'loaded') {
            return;
        }
        if (realm.dataset.toppvpState === 'loading') {
            return;
        }

        const url = realm.dataset.toppvpUrl;
        if (!url) {
            showState(realm, 'error');
            return;
        }

        realm.dataset.toppvpState = 'loading';
        showState(realm, 'loading');
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 4500);
        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: controller.signal,
            });
            if (!response.ok) {
                throw new Error();
            }
            const payload = await response.json();
            if (payload?.status !== 'success' || !Array.isArray(payload.players)) {
                throw new Error();
            }

            const list = realm.querySelector('[data-toppvp-players]');
            if (!(list instanceof HTMLOListElement)) {
                throw new Error();
            }
            const rows = payload.players.map(playerRow).filter((row) => row !== null);
            list.replaceChildren(...rows);
            realm.dataset.toppvpState = 'loaded';
            showState(realm, rows.length > 0 ? 'players' : 'empty');
        } catch {
            realm.dataset.toppvpState = 'error';
            showState(realm, 'error');
        } finally {
            window.clearTimeout(timeout);
        }
    };

    const show = (index) => {
        if (realms.length === 0) {
            return;
        }
        current = (index + realms.length) % realms.length;
        realms.forEach((realm, realmIndex) => {
            if (realm instanceof HTMLElement) {
                realm.hidden = realmIndex !== current;
            }
        });
        if (position instanceof HTMLElement) {
            position.textContent = `${current + 1} / ${realms.length}`;
        }
        load(realms[current]);
    };

    container.querySelector('[data-toppvp-previous]')?.addEventListener(
        'click',
        () => show(current - 1),
    );
    container.querySelector('[data-toppvp-next]')?.addEventListener(
        'click',
        () => show(current + 1),
    );
    show(0);
});
