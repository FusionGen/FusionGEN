'use strict';

document.querySelectorAll('[data-sidebox-top]').forEach((container) => {
    if (!(container instanceof HTMLElement)) {
        return;
    }

    const realmSelect = container.querySelector('[data-top-realm]');
    const list = container.querySelector('[data-top-list]');
    const content = container.querySelector('[data-top-content]');
    const loading = container.querySelector('[data-top-loading]');
    const error = container.querySelector('[data-top-error]');
    const periods = container.querySelector('[data-top-periods]');
    if (
        !(realmSelect instanceof HTMLSelectElement)
        || !(list instanceof HTMLElement)
        || !(content instanceof HTMLElement)
        || !(loading instanceof HTMLElement)
        || !(error instanceof HTMLElement)
        || !(periods instanceof HTMLElement)
    ) {
        return;
    }

    const cache = new Map();
    let type = 'pvp';
    let period = 'total';
    let request = null;

    const safeUrl = (value) => {
        if (typeof value !== 'string' || value.length > 2048) {
            return null;
        }
        try {
            const url = new URL(value, window.location.origin);
            return url.origin === window.location.origin ? url.href : null;
        } catch {
            return null;
        }
    };

    const safeImage = (value) => {
        if (typeof value !== 'string' || value.length > 2048) {
            return '';
        }
        try {
            const url = new URL(value, window.location.origin);
            return url.protocol === 'https:' || url.origin === window.location.origin
                ? url.href
                : '';
        } catch {
            return '';
        }
    };

    const image = (url, className) => {
        const source = safeImage(url);
        if (source === '') {
            return null;
        }
        const element = document.createElement('img');
        element.src = source;
        element.alt = '';
        element.width = 20;
        element.height = 20;
        element.loading = 'lazy';
        element.decoding = 'async';
        element.className = className;
        return element;
    };

    const playerRow = (player, scoreLabel, showLevel) => {
        if (
            typeof player !== 'object'
            || player === null
            || !Number.isSafeInteger(player.rank)
            || player.rank < 1
            || typeof player.name !== 'string'
            || player.name.length === 0
            || player.name.length > 64
            || typeof player.guild !== 'string'
            || player.guild.length > 64
            || !Number.isSafeInteger(player.classId)
            || player.classId < 1
            || player.classId > 20
            || !Number.isSafeInteger(player.level)
            || player.level < 1
            || player.level > 255
            || !Number.isSafeInteger(player.score)
            || player.score < 0
            || !Number.isSafeInteger(player.guid)
            || player.guid < 1
            || !Number.isSafeInteger(player.realmId)
            || player.realmId < 1
        ) {
            return null;
        }
        const profileUrl = safeUrl(player.url);
        if (profileUrl === null) {
            return null;
        }

        const row = document.createElement('article');
        row.className = 'sidebox-top__row';
        const rank = document.createElement('span');
        rank.className = `sidebox-top__rank sidebox-top__rank--${Math.min(player.rank, 4)}`;
        rank.textContent = String(player.rank);
        const icons = document.createElement('span');
        icons.className = 'sidebox-top__icons';
        const race = image(player.raceIcon, 'sidebox-top__icon');
        const characterClass = image(player.classIcon, 'sidebox-top__icon');
        if (race !== null) {
            icons.append(race);
        }
        if (characterClass !== null) {
            icons.append(characterClass);
        }
        const identity = document.createElement('span');
        identity.className = 'sidebox-top__identity';
        const profile = document.createElement('a');
        profile.href = profileUrl;
        profile.className = `color-c${player.classId}`;
        profile.textContent = player.name;
        profile.dataset.characterTip = String(player.guid);
        profile.dataset.realm = String(player.realmId);
        identity.append(profile);
        if (showLevel || player.guild !== '') {
            const details = document.createElement('small');
            const values = [];
            if (showLevel) {
                values.push(`${container.dataset.labelLevel ?? ''}: ${player.level}`);
            }
            if (player.guild !== '') {
                values.push(player.guild);
            }
            details.textContent = values.join(' · ');
            identity.append(details);
        }
        const score = document.createElement('span');
        score.className = 'sidebox-top__score';
        score.textContent = `${scoreLabel}: ${player.score}`;
        row.append(rank, icons, identity, score);

        return row;
    };

    const guildRow = (guild) => {
        if (
            typeof guild !== 'object'
            || guild === null
            || !Number.isSafeInteger(guild.rank)
            || guild.rank < 1
            || typeof guild.name !== 'string'
            || guild.name.length === 0
            || guild.name.length > 64
            || typeof guild.leaderName !== 'string'
            || guild.leaderName.length === 0
            || guild.leaderName.length > 64
            || !Number.isSafeInteger(guild.score)
            || guild.score < 0
            || !Number.isSafeInteger(guild.leaderGuid)
            || guild.leaderGuid < 1
            || !Number.isSafeInteger(guild.realmId)
            || guild.realmId < 1
        ) {
            return null;
        }
        const leaderUrl = safeUrl(guild.leaderUrl);
        if (leaderUrl === null) {
            return null;
        }

        const row = document.createElement('article');
        row.className = 'sidebox-top__row';
        const rank = document.createElement('span');
        rank.className = `sidebox-top__rank sidebox-top__rank--${Math.min(guild.rank, 4)}`;
        rank.textContent = String(guild.rank);
        const icons = document.createElement('span');
        icons.className = 'sidebox-top__icons';
        const faction = image(guild.factionIcon, 'sidebox-top__icon sidebox-top__icon--faction');
        if (faction !== null) {
            icons.append(faction);
        }
        const identity = document.createElement('span');
        identity.className = 'sidebox-top__identity';
        const name = document.createElement('strong');
        name.textContent = guild.name;
        const leader = document.createElement('a');
        leader.href = leaderUrl;
        leader.textContent = `${container.dataset.labelLeader ?? ''}: ${guild.leaderName}`;
        leader.dataset.characterTip = String(guild.leaderGuid);
        leader.dataset.realm = String(guild.realmId);
        identity.append(name, leader);
        const score = document.createElement('span');
        score.className = 'sidebox-top__score';
        score.textContent = `${container.dataset.labelPoints ?? ''}: ${guild.score}`;
        row.append(rank, icons, identity, score);

        return row;
    };

    const render = () => {
        const payload = cache.get(realmSelect.value);
        if (typeof payload !== 'object' || payload === null) {
            return;
        }
        const capabilities = payload.capabilities ?? {};
        const typeButton = container.querySelector(`[data-top-type="${type}"]`);
        if (!(typeButton instanceof HTMLButtonElement) || typeButton.hidden) {
            type = 'pvp';
        }
        container.querySelectorAll('[data-top-type]').forEach((button) => {
            if (button instanceof HTMLButtonElement) {
                const supported = button.dataset.topType === 'pvp'
                    || capabilities[button.dataset.topType] === true;
                button.hidden = !supported;
                button.classList.toggle('is-active', button.dataset.topType === type);
                button.setAttribute('aria-pressed', button.dataset.topType === type ? 'true' : 'false');
            }
        });

        periods.hidden = type !== 'pvp';
        periods.querySelectorAll('[data-top-period]').forEach((button) => {
            if (button instanceof HTMLButtonElement) {
                const supported = button.dataset.topPeriod === 'total'
                    || capabilities[button.dataset.topPeriod] === true;
                button.hidden = !supported;
                button.classList.toggle('is-active', button.dataset.topPeriod === period);
                button.setAttribute('aria-pressed', button.dataset.topPeriod === period ? 'true' : 'false');
            }
        });

        const rows = type === 'pvp'
            ? payload.pvp?.[period]
            : payload[type];
        const validRows = Array.isArray(rows) ? rows : [];
        const elements = type === 'guilds'
            ? validRows.map(guildRow)
            : validRows.map((player) => playerRow(
                player,
                type === 'pvp'
                    ? container.dataset.labelKills ?? ''
                    : container.dataset.labelPoints ?? '',
                type === 'achievements',
            ));
        const rendered = elements.filter((row) => row !== null);
        if (rendered.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'sidebox-top__empty';
            empty.textContent = type === 'guilds'
                ? container.dataset.labelNoGuilds ?? ''
                : container.dataset.labelNoPlayers ?? '';
            list.replaceChildren(empty);
        } else {
            list.replaceChildren(...rendered);
        }
    };

    const setState = (state) => {
        loading.hidden = state !== 'loading';
        error.hidden = state !== 'error';
        content.hidden = state !== 'content';
    };

    const load = async () => {
        const option = realmSelect.selectedOptions[0];
        const url = option instanceof HTMLOptionElement ? option.dataset.url : '';
        if (!url) {
            setState('error');
            return;
        }
        if (cache.has(realmSelect.value)) {
            setState('content');
            render();
            return;
        }

        request?.abort();
        request = new AbortController();
        const timeout = window.setTimeout(() => request?.abort(), 4500);
        setState('loading');
        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: request.signal,
            });
            if (!response.ok) {
                throw new Error();
            }
            const payload = await response.json();
            if (payload?.status !== 'success' || typeof payload.rankings !== 'object') {
                throw new Error();
            }
            cache.set(realmSelect.value, payload.rankings);
            setState('content');
            render();
        } catch {
            setState('error');
        } finally {
            window.clearTimeout(timeout);
        }
    };

    container.querySelectorAll('[data-top-type]').forEach((button) => {
        button.addEventListener('click', () => {
            type = button.dataset.topType ?? 'pvp';
            render();
        });
    });
    container.querySelectorAll('[data-top-period]').forEach((button) => {
        button.addEventListener('click', () => {
            period = button.dataset.topPeriod ?? 'total';
            render();
        });
    });
    realmSelect.addEventListener('change', () => {
        try {
            window.localStorage.setItem('fusiongen.sidebox_top.realm', realmSelect.value);
        } catch {
        }
        load();
    });

    try {
        const remembered = window.localStorage.getItem('fusiongen.sidebox_top.realm');
        if (remembered !== null && Array.from(realmSelect.options).some((option) => option.value === remembered)) {
            realmSelect.value = remembered;
        }
    } catch {
    }
    load();
});
