'use strict';

(() => {
    const captchaProvider = document.querySelector('[data-captcha-provider]');
    if (captchaProvider instanceof HTMLSelectElement) {
        const blocks = document.querySelectorAll('[data-captcha-providers]');
        const synchronizeCaptchaSettings = () => {
            blocks.forEach((block) => {
                const visible = (block.dataset.captchaProviders || '').split(/\s+/).includes(captchaProvider.value);
                block.hidden = !visible;
                if (block instanceof HTMLFieldSetElement) block.disabled = !visible;
                block.querySelectorAll('input, select, textarea, button').forEach((input) => {
                    input.disabled = !visible;
                });
            });
        };
        captchaProvider.addEventListener('change', synchronizeCaptchaSettings);
        synchronizeCaptchaSettings();
    }

    const chartColor = (name, fallback) => {
        const value = getComputedStyle(document.documentElement)
            .getPropertyValue(name)
            .trim();

        return value || fallback;
    };

    const chartPoints = (panel) => Array.from(
        panel.querySelectorAll('[data-admin-chart-data] [data-value]'),
        (item) => ({
            label: item instanceof HTMLElement ? item.dataset.label || '' : '',
            value: item instanceof HTMLElement
                ? Math.max(0, Number.parseInt(item.dataset.value || '0', 10) || 0)
                : 0,
        }),
    );

    const drawChart = (panel) => {
        if (!(panel instanceof HTMLElement) || panel.hidden) {
            return;
        }
        const canvas = panel.querySelector('[data-admin-chart-canvas]');
        if (!(canvas instanceof HTMLCanvasElement)) {
            return;
        }
        const context = canvas.getContext('2d');
        if (context === null) {
            return;
        }

        const points = chartPoints(panel);
        const width = Math.max(160, Math.floor(canvas.clientWidth || 800));
        const height = 240;
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.floor(width * ratio);
        canvas.height = Math.floor(height * ratio);
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        context.clearRect(0, 0, width, height);

        const padding = { top: 18, right: 33, bottom: 36, left: 38 };
        const graphWidth = width - padding.left - padding.right;
        const graphHeight = height - padding.top - padding.bottom;
        const peak = Math.max(1, ...points.map((point) => point.value));
        const steps = Math.min(4, peak);
        const maximum = Math.ceil(peak / steps) * steps;
        const grid = chartColor('--admin-border', '#3a3f47');
        const text = chartColor('--admin-muted', '#a6aab1');
        const accent = chartColor('--admin-accent', '#0088cc');

        context.strokeStyle = grid;
        context.fillStyle = text;
        context.font = '12px sans-serif';
        context.lineWidth = 1;
        for (let step = 0; step <= steps; step += 1) {
            const y = padding.top + (graphHeight * step / steps);
            context.beginPath();
            context.moveTo(padding.left, y);
            context.lineTo(width - padding.right, y);
            context.stroke();
            context.fillText(
                String(Math.round(maximum * (steps - step) / steps)),
                6,
                y + 4,
            );
        }

        if (points.length === 0) {
            return;
        }
        const x = (index) => padding.left + (
            points.length === 1 ? graphWidth / 2 : graphWidth * index / (points.length - 1)
        );
        const y = (value) => padding.top + graphHeight - (graphHeight * value / maximum);

        context.beginPath();
        context.moveTo(x(0), height - padding.bottom);
        points.forEach((point, index) => context.lineTo(x(index), y(point.value)));
        context.lineTo(x(points.length - 1), height - padding.bottom);
        context.closePath();
        const wash = context.createLinearGradient(0, padding.top, 0, height - padding.bottom);
        wash.addColorStop(0, accent);
        wash.addColorStop(1, 'transparent');
        context.fillStyle = wash;
        context.globalAlpha = 0.45;
        context.fill();
        context.globalAlpha = 1;

        context.beginPath();
        points.forEach((point, index) => {
            if (index === 0) {
                context.moveTo(x(index), y(point.value));
            } else {
                context.lineTo(x(index), y(point.value));
            }
        });
        context.strokeStyle = accent;
        context.lineWidth = 2;
        context.stroke();

        context.textAlign = 'center';
        const labelStep = Math.max(1, Math.ceil((points.length - 1) / Math.max(1, Math.floor(graphWidth / 76))));
        points.forEach((point, index) => {
            context.beginPath();
            context.arc(x(index), y(point.value), 3, 0, Math.PI * 2);
            context.fillStyle = accent;
            context.fill();
            if (index === points.length - 1 || (index % labelStep === 0 && points.length - 1 - index >= labelStep)) {
                context.save();
                context.translate(x(index), height - 9);

                context.fillStyle = text;
                context.fillText(point.label, 0, 0, 64);
                context.restore();
            }
        });
    };

    document.querySelectorAll('[data-visitor-chart]').forEach((chart) => {
        const panels = Array.from(chart.querySelectorAll('[data-visitor-chart-panel]'));
        const selector = chart.querySelector('[data-visitor-chart-selector]');
        const drawVisible = () => panels.forEach((panel) => drawChart(panel));
        if (selector instanceof HTMLSelectElement) {
            selector.addEventListener('change', () => requestAnimationFrame(drawVisible));
        }
        requestAnimationFrame(drawVisible);
        if ('ResizeObserver' in window) {
            const observer = new ResizeObserver(() => requestAnimationFrame(drawVisible));
            observer.observe(chart);
        }
    });

    const updateCsrf = (name, hash) => {
        if (typeof name !== 'string' || typeof hash !== 'string' || hash === '') {
            return;
        }
        document.querySelectorAll('input[type="hidden"]').forEach((input) => {
            if (input instanceof HTMLInputElement && input.name === name) {
                input.value = hash;
            }
        });
    };

    const updateText = (scope, selector, value) => {
        const field = scope.querySelector(selector);
        if (field instanceof HTMLElement && typeof value === 'string') {
            field.textContent = value || '—';
        }
    };

    const applyUpdateStatus = (scope, result) => {
        updateText(scope, '[data-update-status]', result.statusLabel);
        updateText(scope, '[data-update-local-version]', result.localVersion);
        updateText(scope, '[data-update-remote-version]', result.remoteVersion);
        updateText(scope, '[data-update-checked-at]', result.checkedAt);
        updateText(scope, '[data-update-last-successful]', result.lastSuccessfulCheckAt);

        const release = scope.querySelector('[data-update-release-link]');
        if (!(release instanceof HTMLAnchorElement)) {
            return;
        }
        try {
            const url = new URL(result.releaseUrl);
            if (url.protocol !== 'https:' || url.hostname !== 'github.com') {
                throw new Error('Invalid release URL.');
            }
            release.href = url.href;
            release.hidden = false;
        } catch {
            release.hidden = true;
            release.removeAttribute('href');
        }
    };

    const requestUpdateStatus = async (form, automatic = false) => {
        const scope = automatic
            ? form.closest('.admin-update-widget') || document
            : document;
        const message = scope.querySelector('[data-update-message]');
        const button = form.querySelector('button[type="submit"]');
        if (button instanceof HTMLButtonElement) {
            button.disabled = true;
        }
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
            });
            const result = await response.json();
            const csrf = form.querySelector('input[type="hidden"]');
            updateCsrf(
                csrf instanceof HTMLInputElement ? csrf.name : '',
                result.csrfHash,
            );
            if (!response.ok) {
                throw new Error(typeof result.message === 'string' ? result.message : '');
            }
            if (typeof result.statusLabel !== 'string' || result.statusLabel.trim() === '') {
                throw new Error(form.dataset.errorMessage || '');
            }
            applyUpdateStatus(scope, result);
            if (message instanceof HTMLElement) {
                message.textContent = result.message || result.statusLabel || '';
                message.classList.remove('admin-update-error');
            }
        } catch (error) {
            if (message instanceof HTMLElement) {
                message.textContent = error instanceof Error && !(error instanceof SyntaxError) && !(error instanceof TypeError) && error.message !== ''
                    ? error.message
                    : form.dataset.errorMessage || '';
                message.classList.add('admin-update-error');
            }
        } finally {
            if (button instanceof HTMLButtonElement) {
                button.disabled = false;
            }
        }
    };

    document.querySelectorAll('[data-admin-update-widget]').forEach((form) => {
        if (form instanceof HTMLFormElement) {
            void requestUpdateStatus(form, true);
        }
    });
    document.querySelectorAll('[data-admin-update-check]').forEach((form) => {
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            void requestUpdateStatus(form);
        });
    });

    const appendPreflightValue = (container, label, value) => {
        const paragraph = document.createElement('p');
        const strong = document.createElement('strong');
        paragraph.append(document.createTextNode(`${label}: `));
        strong.textContent = String(value);
        paragraph.append(strong);
        container.append(paragraph);
    };

    const renderUpdatePreflight = (container, result) => {
        const preflight = result.preflight;
        const labels = result.labels;
        if (
            typeof preflight !== 'object'
            || preflight === null
            || typeof labels !== 'object'
            || labels === null
            || typeof preflight.ready !== 'boolean'
        ) {
            throw new Error('Invalid update preflight response.');
        }

        const statusParagraph = document.createElement('p');
        const status = document.createElement('strong');
        status.className = preflight.ready
            ? 'admin-update-ready'
            : 'admin-update-blocked';
        status.textContent = preflight.ready
            ? String(labels.ready || '')
            : String(labels.blocked || '');
        statusParagraph.append(status);

        const content = document.createDocumentFragment();
        content.append(statusParagraph);
        appendPreflightValue(content, String(labels.platform || ''), preflight.platform || '—');
        appendPreflightValue(
            content,
            String(labels.processUser || ''),
            preflight.processUser || '—',
        );
        appendPreflightValue(
            content,
            String(labels.protectedConfigs || ''),
            Number.isInteger(preflight.protectedCount) ? preflight.protectedCount : 0,
        );

        if (!preflight.ready && Array.isArray(preflight.issues) && preflight.issues.length > 0) {
            const wrapper = document.createElement('div');
            wrapper.className = 'table-responsive admin-table-wrap';
            const table = document.createElement('table');
            table.className = 'table table-responsive-md mb-0 admin-table';
            const head = document.createElement('thead');
            const headRow = document.createElement('tr');
            [labels.path, labels.problem].forEach((label) => {
                const heading = document.createElement('th');
                heading.textContent = String(label || '');
                headRow.append(heading);
            });
            head.append(headRow);
            table.append(head);

            const body = document.createElement('tbody');
            preflight.issues.forEach((issue) => {
                if (typeof issue !== 'object' || issue === null) {
                    return;
                }
                const row = document.createElement('tr');
                const pathCell = document.createElement('td');
                const path = document.createElement('code');
                path.className = 'admin-update-path';
                path.textContent = String(issue.path || '');
                pathCell.append(path);
                const reason = document.createElement('td');
                reason.textContent = String(issue.reason || '');
                row.append(pathCell, reason);
                body.append(row);
            });
            table.append(body);
            wrapper.append(table);
            content.append(wrapper);
        }
        if (preflight.issuesTruncated === true) {
            const truncated = document.createElement('p');
            truncated.textContent = String(labels.issuesTruncated || '');
            content.append(truncated);
        }

        container.replaceChildren(content);
        container.setAttribute('aria-busy', 'false');
        const installButton = document.querySelector('[data-update-install-button]');
        if (installButton instanceof HTMLButtonElement) {
            installButton.disabled = !preflight.ready;
        }
    };

    const requestUpdatePreflight = async (container) => {
        const url = container.dataset.url || '';
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 20_000);
        try {
            const response = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: controller.signal,
            });
            const result = await response.json();
            if (!response.ok) {
                throw new Error(typeof result.message === 'string' ? result.message : '');
            }
            renderUpdatePreflight(container, result);
        } catch (error) {
            const message = document.createElement('p');
            message.className = 'admin-update-blocked';
            message.setAttribute('role', 'alert');
            message.textContent = error instanceof Error && !(error instanceof SyntaxError) && !(error instanceof TypeError) && error.message !== ''
                ? error.message
                : container.dataset.errorMessage || '';
            container.replaceChildren(message);
            container.setAttribute('aria-busy', 'false');
            const installButton = document.querySelector('[data-update-install-button]');
            if (installButton instanceof HTMLButtonElement) installButton.disabled = true;
        } finally {
            window.clearTimeout(timeout);
        }
    };

    // SMTP test mail: explicit confirmation, fresh CSRF and no ambiguous POST replay.
    document.addEventListener('click', async (event) => {
        const button = event.target instanceof Element ? event.target.closest('[data-smtp-test]') : null;
        if (!(button instanceof HTMLButtonElement) || button.disabled || typeof window.Swal?.fire !== 'function') return;
        event.preventDefault();
        button.disabled = true;
        const text = button.dataset;
        const escape = value => String(value).replace(/[&<>"']/g, character => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[character]));
        try {
            const result = await window.Swal.fire({
                title: text.title, input: 'email', inputLabel: text.label,
                inputValue: text.recipient || '',
                inputAttributes: {maxlength: '254', autocomplete: 'email', spellcheck: 'false'},
                showCancelButton: true, confirmButtonText: text.send, cancelButtonText: text.cancel,
                showLoaderOnConfirm: true, buttonsStyling: false,
                allowOutsideClick: () => !window.Swal.isLoading(),
                allowEscapeKey: () => !window.Swal.isLoading(),
                customClass: {popup: 'fusiongen-swal', actions: 'fusiongen-swal__actions',
                    confirmButton: 'btn btn-primary fusiongen-swal__confirm', cancelButton: 'btn btn-secondary fusiongen-swal__cancel'},
                inputValidator: value => {
                    const email = value.trim();
                    return email.length > 254 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) ? text.invalid : undefined;
                },
                preConfirm: async value => {
                    const controller = new AbortController();
                    const timeout = window.setTimeout(() => controller.abort(), 30000);
                    let attempted = false;
                    let message = '';
                    try {
                        const send = async () => {
                            const endpoint = new URL(text.url, window.location.href);
                            const tokenUrl = new URL(text.tokenUrl, window.location.href);
                            if (endpoint.origin !== window.location.origin || tokenUrl.origin !== window.location.origin) throw new Error();
                            const tokenResponse = await window.fetch(tokenUrl.href, {credentials: 'same-origin', cache: 'no-store', signal: controller.signal,
                                headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
                            const token = await tokenResponse.json();
                            if (!tokenResponse.ok || token?.status !== 'success' || typeof token.csrfName !== 'string'
                                || !/^[A-Za-z0-9_-]{1,128}$/.test(token.csrfName) || typeof token.csrfHash !== 'string' || token.csrfHash === '') throw new Error();
                            window.FusionGenAdmin.updateCsrf(token.csrfName, token.csrfHash);
                            const body = new URLSearchParams({email: value.trim(), [token.csrfName]: token.csrfHash});
                            attempted = true;
                            const response = await window.fetch(endpoint.href, {method: 'POST', credentials: 'same-origin', signal: controller.signal, body,
                                headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
                            const payload = await response.json();
                            window.FusionGenAdmin.updateCsrf(payload?.csrfName, payload?.csrfHash);
                            if (!response.ok || payload?.ok !== true || typeof payload.message !== 'string' || payload.message === '') {
                                if (payload?.ok === false && typeof payload.message === 'string') message = payload.message;
                                throw new Error();
                            }
                            return payload;
                        };
                        return window.navigator?.locks
                            ? await window.navigator.locks.request('fusiongen-csrf:' + new URL(text.tokenUrl, window.location.href).pathname, send)
                            : await send();
                    } catch {
                        window.Swal.showValidationMessage(escape(message || (attempted ? text.uncertain : text.failed)));
                        return false;
                    } finally {
                        window.clearTimeout(timeout);
                    }
                },
            });
            if (result.isConfirmed === true && result.value?.ok === true) {
                await window.FusionGenAdmin.alert('success', result.value.message);
            }
        } finally {
            button.disabled = false;
        }
    });

    document.querySelectorAll('[data-admin-update-preflight]').forEach((container) => {
        if (container instanceof HTMLElement) {
            void requestUpdatePreflight(container);
        }
    });

})();
