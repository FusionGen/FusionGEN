(() => {
    'use strict';

    document.querySelectorAll('[data-sidebox-shoutbox]').forEach((container) => {
        if (!(container instanceof HTMLElement)) {
            return;
        }

        const loading = container.querySelector('[data-shoutbox-loading]');
        const empty = container.querySelector('[data-shoutbox-empty]');
        const error = container.querySelector('[data-shoutbox-error]');
        const messages = container.querySelector('[data-shoutbox-messages]');
        const composer = container.querySelector('[data-shoutbox-composer]');
        const login = container.querySelector('[data-shoutbox-login]');
        const denied = container.querySelector('[data-shoutbox-denied]');
        const form = container.querySelector('[data-shoutbox-form]');
        const messageInput = container.querySelector('[data-shoutbox-message]');
        const counter = container.querySelector('[data-shoutbox-counter]');
        const submit = container.querySelector('[data-shoutbox-submit]');
        const feedback = container.querySelector('[data-shoutbox-feedback]');
        const navigation = container.querySelector('[data-shoutbox-navigation]');
        const newer = container.querySelector('[data-shoutbox-newer]');
        const older = container.querySelector('[data-shoutbox-older]');
        const messageLimit = Number.parseInt(container.dataset.messageLimit || '255', 10);
        const placementId = Number.parseInt(container.dataset.placementId || '0', 10);
        const refreshInterval = Number.parseInt(
            container.dataset.refreshInterval || '0',
            10,
        );
        let csrfName = container.querySelector('[data-shoutbox-csrf]')?.name || '';
        let csrfHash = container.querySelector('[data-shoutbox-csrf]')?.value || '';
        let pages = [];
        let currentPage = 0;
        let loadingPage = false;

        if (
            !(loading instanceof HTMLElement)
            || !(empty instanceof HTMLElement)
            || !(error instanceof HTMLElement)
            || !(messages instanceof HTMLElement)
            || !(composer instanceof HTMLElement)
            || !(login instanceof HTMLElement)
            || !(denied instanceof HTMLElement)
            || !(form instanceof HTMLFormElement)
            || !(messageInput instanceof HTMLTextAreaElement)
            || !(counter instanceof HTMLElement)
            || !(submit instanceof HTMLButtonElement)
            || !(feedback instanceof HTMLElement)
            || !(navigation instanceof HTMLElement)
            || !(newer instanceof HTMLButtonElement)
            || !(older instanceof HTMLButtonElement)
            || !Number.isSafeInteger(messageLimit)
            || messageLimit < 1
            || messageLimit > 255
            || !Number.isSafeInteger(placementId)
            || placementId < 1
        ) {
            return;
        }

        const visible = (element, show) => {
            element.hidden = !show;
        };

        const characterLength = (value) => Array.from(value).length;

        const updateCsrf = (payload) => {
            if (
                typeof payload?.csrfName !== 'string'
                || typeof payload?.csrfHash !== 'string'
                || payload.csrfName.length === 0
                || payload.csrfHash.length === 0
            ) {
                return;
            }
            csrfName = payload.csrfName;
            csrfHash = payload.csrfHash;
            document.querySelectorAll('input[type="hidden"]').forEach((input) => {
                if (input instanceof HTMLInputElement && input.name === csrfName) {
                    input.value = csrfHash;
                }
            });
        };

        const validMessage = (message) => (
            typeof message === 'object'
            && message !== null
            && Number.isSafeInteger(message.id)
            && message.id > 0
            && Number.isSafeInteger(message.author)
            && message.author > 0
            && typeof message.nickname === 'string'
            && message.nickname.length > 0
            && message.nickname.length <= 32
            && typeof message.content === 'string'
            && characterLength(message.content) > 0
            && characterLength(message.content) <= messageLimit
            && Number.isSafeInteger(message.date)
            && message.date > 0
            && typeof message.isStaff === 'boolean'
        );

        const validPage = (payload) => (
            typeof payload === 'object'
            && payload !== null
            && Array.isArray(payload.messages)
            && payload.messages.length <= 20
            && payload.messages.every(validMessage)
            && typeof payload.hasOlder === 'boolean'
            && (
                payload.nextBefore === null
                || (Number.isSafeInteger(payload.nextBefore) && payload.nextBefore > 0)
            )
            && typeof payload.authenticated === 'boolean'
            && typeof payload.canPost === 'boolean'
            && typeof payload.canDelete === 'boolean'
            && Number.isSafeInteger(payload.now)
            && payload.now > 0
        );

        const profileUrl = (author) => {
            const base = container.dataset.profileBaseUrl;
            if (typeof base !== 'string' || base.length === 0) {
                return null;
            }
            const url = new URL(`${base.replace(/\/$/, '')}/${author}`, window.location.origin);

            return url.origin === window.location.origin ? url.href : null;
        };

        const relativeTime = (timestamp, now) => {
            const seconds = Math.min(0, timestamp - now);
            const absolute = Math.abs(seconds);
            let amount = seconds;
            let unit = 'second';
            if (absolute >= 86_400) {
                amount = Math.ceil(seconds / 86_400);
                unit = 'day';
            } else if (absolute >= 3_600) {
                amount = Math.ceil(seconds / 3_600);
                unit = 'hour';
            } else if (absolute >= 60) {
                amount = Math.ceil(seconds / 60);
                unit = 'minute';
            }
            try {
                return new Intl.RelativeTimeFormat(document.documentElement.lang || undefined, {
                    numeric: 'auto',
                }).format(amount, unit);
            } catch {
                return `${absolute}s ${container.dataset.agoLabel || ''}`.trim();
            }
        };

        const confirmDelete = async () => {
            if (window.Swal && typeof window.Swal.fire === 'function') {
                const result = await window.Swal.fire({
                    icon: 'warning',
                    title: container.dataset.confirmDeleteTitle || '',
                    text: container.dataset.confirmDeleteLabel || '',
                    showCancelButton: true,
                    confirmButtonText: container.dataset.deleteLabel || '',
                    cancelButtonText: container.dataset.cancelLabel || '',
                });

                return result.isConfirmed === true;
            }

            return window.confirm(container.dataset.confirmDeleteLabel || '');
        };

        const request = async (url, options = {}) => {
            if (typeof url !== 'string' || url.length === 0) {
                throw new Error('Shoutbox request URL is missing.');
            }
            const target = new URL(url, window.location.origin);
            if (target.origin !== window.location.origin) {
                throw new Error('Cross-origin shoutbox request blocked.');
            }
            target.searchParams.set('placement', String(placementId));
            const controller = new AbortController();
            const timeout = window.setTimeout(() => controller.abort(), 5000);
            try {
                const response = await fetch(target.href, {
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: controller.signal,
                    ...options,
                });
                const payload = await response.json();
                updateCsrf(payload);

                return { response, payload };
            } finally {
                window.clearTimeout(timeout);
            }
        };

        const setFeedback = (message, state = 'error') => {
            feedback.textContent = message;
            feedback.dataset.state = state;
            visible(feedback, message !== '');
        };

        const deleteShout = async (id) => {
            if (!(await confirmDelete())) {
                return;
            }
            const body = new FormData();
            body.set('confirm', 'delete');
            if (csrfName !== '' && csrfHash !== '') {
                body.set(csrfName, csrfHash);
            }
            try {
                const { response, payload } = await request(
                    `${container.dataset.deleteBaseUrl}/${id}`,
                    { method: 'POST', body },
                );
                if (!response.ok || payload?.status !== 'success') {
                    throw new Error('Shout deletion failed.');
                }
                setFeedback(typeof payload.message === 'string' ? payload.message : '', 'success');
                await loadLatest();
            } catch {
                setFeedback(container.dataset.deleteFailedLabel || '');
            }
        };

        const messageNode = (message, page) => {
            const article = document.createElement('article');
            const date = document.createElement('time');
            const author = document.createElement('div');
            const link = document.createElement('a');
            const content = document.createElement('p');
            article.className = 'shout';
            date.className = 'shout_date';
            date.dateTime = new Date(message.date * 1000).toISOString();
            date.title = new Date(message.date * 1000).toLocaleString();
            date.textContent = relativeTime(message.date, page.now);
            author.className = message.isStaff ? 'shout_author shout_staff' : 'shout_author';
            link.textContent = message.nickname;
            link.title = container.dataset.viewProfileLabel || '';
            const url = profileUrl(message.author);
            if (url !== null) {
                link.href = url;
            }
            if (message.isStaff) {
                const staff = document.createElement('span');
                staff.className = 'sidebox-shoutbox__staff-icon';
                staff.setAttribute('aria-hidden', 'true');
                staff.textContent = '★';
                author.append(staff);
            }
            author.append(link, document.createTextNode(` ${container.dataset.saidLabel || ''}:`));
            if (page.canDelete) {
                const remove = document.createElement('button');
                remove.className = 'nice_button sidebox-shoutbox__delete';
                remove.type = 'button';
                remove.textContent = '×';
                remove.title = container.dataset.deleteLabel || '';
                remove.setAttribute('aria-label', container.dataset.deleteLabel || '');
                remove.addEventListener('click', () => deleteShout(message.id));
                date.append(remove);
            }
            content.className = 'shout_content';
            content.textContent = message.content;
            article.append(date, author, content);

            return article;
        };

        const render = () => {
            const page = pages[currentPage];
            if (!validPage(page)) {
                throw new Error('Invalid shoutbox response.');
            }
            visible(loading, false);
            visible(error, false);
            visible(composer, page.authenticated && page.canPost);
            visible(login, !page.authenticated);
            visible(denied, page.authenticated && !page.canPost);
            visible(empty, page.messages.length === 0);
            visible(messages, page.messages.length > 0);
            messages.replaceChildren(...page.messages.map((message) => messageNode(message, page)));
            newer.disabled = currentPage === 0;
            older.disabled = !page.hasOlder;
            visible(navigation, currentPage > 0 || page.hasOlder);
        };

        const load = async (before = null, append = false) => {
            if (loadingPage) {
                return;
            }
            loadingPage = true;
            try {
                const url = new URL(container.dataset.messagesUrl || '', window.location.origin);
                if (url.origin !== window.location.origin) {
                    throw new Error('Cross-origin shoutbox request blocked.');
                }
                if (Number.isSafeInteger(before) && before > 0) {
                    url.searchParams.set('before', String(before));
                }
                const { response, payload } = await request(url.href);
                if (!response.ok || payload?.status !== 'success' || !validPage(payload)) {
                    throw new Error('Shoutbox request failed.');
                }
                if (append) {
                    pages = pages.slice(0, currentPage + 1);
                    pages.push(payload);
                    currentPage += 1;
                } else {
                    pages = [payload];
                    currentPage = 0;
                }
                render();
            } catch {
                visible(loading, false);
                visible(empty, false);
                visible(messages, false);
                visible(navigation, false);
                visible(error, true);
            } finally {
                loadingPage = false;
            }
        };

        const loadLatest = () => load();

        messageInput.addEventListener('input', () => {
            counter.textContent = `${characterLength(messageInput.value)} / ${messageLimit}`;
        });
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const value = messageInput.value.trim();
            const length = characterLength(value);
            if (length < 1 || length > messageLimit) {
                setFeedback(container.dataset.invalidLabel || '');
                return;
            }
            submit.disabled = true;
            setFeedback('');
            try {
                const { response, payload } = await request(container.dataset.submitUrl, {
                    method: 'POST',
                    body: new FormData(form, event.submitter),
                });
                if (!response.ok || payload?.status !== 'success') {
                    setFeedback(
                        typeof payload?.message === 'string'
                            ? payload.message
                            : (container.dataset.invalidLabel || ''),
                    );
                    return;
                }
                messageInput.value = '';
                counter.textContent = `0 / ${messageLimit}`;
                setFeedback(typeof payload.message === 'string' ? payload.message : '', 'success');
                await loadLatest();
            } catch {
                setFeedback(container.dataset.invalidLabel || '');
            } finally {
                submit.disabled = false;
            }
        });
        newer.addEventListener('click', () => {
            if (currentPage > 0) {
                currentPage -= 1;
                render();
            }
        });
        older.addEventListener('click', () => {
            const page = pages[currentPage];
            if (validPage(page) && page.hasOlder && page.nextBefore !== null) {
                load(page.nextBefore, true);
            }
        });

        loadLatest();
        if (Number.isSafeInteger(refreshInterval) && refreshInterval >= 15) {
            window.setInterval(() => {
                if (
                    document.visibilityState === 'visible'
                    && currentPage === 0
                    && document.activeElement !== messageInput
                ) {
                    loadLatest();
                }
            }, refreshInterval * 1000);
        }
    });
})();
