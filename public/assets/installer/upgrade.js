(() => {
    'use strict';
    const form = document.querySelector('[data-upgrade-run]');
    if (!(form instanceof HTMLFormElement)) return;
    const button = form.querySelector('button');
    const field = form.querySelector('[data-upgrade-csrf]');
    const message = document.querySelector('[data-upgrade-message]');
    const phase = document.querySelector('[data-upgrade-phase]');
    const reload = document.querySelector('[data-upgrade-reload]');
    if (!(button instanceof HTMLButtonElement) || !(field instanceof HTMLInputElement)
        || !(message instanceof HTMLElement) || !(phase instanceof HTMLElement)
        || !(reload instanceof HTMLButtonElement)) return;
    reload.addEventListener('click', () => window.location.reload());
    const showError = (status, detail = '') => {
        const code = Number.isInteger(status) && status >= 100 ? ` (HTTP ${status})` : '';
        message.textContent = [detail, message.dataset.requestError + code].filter(Boolean).join(' ');
        message.classList.add('text-danger');
        message.focus();
        reload.hidden = false;
    };
    let running = false;
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (running) return;
        running = true;
        let stopped = false;
        let status = null;
        button.disabled = true;
        try {
            for (;;) {
                status = null;
                const response = await fetch(form.getAttribute('action'), {
                    method: 'POST', credentials: 'same-origin', cache: 'no-store',
                    headers: {'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json'},
                    body: new FormData(form),
                });
                status = response.status;
                if (!response.headers.get('content-type')?.includes('application/json')) {
                    stopped = true;
                    showError(status);
                    break;
                }
                const payload = await response.json();
                if (!payload || typeof payload !== 'object' || Array.isArray(payload)) throw new Error('Invalid upgrade response');
                if (typeof payload.csrfHash === 'string' && payload.csrfHash !== '') field.value = payload.csrfHash;
                if (typeof payload.csrfName === 'string' && payload.csrfName !== '') field.name = payload.csrfName;
                if (!response.ok || payload.error) {
                    stopped = true;
                    showError(status, typeof payload.error === 'string' ? payload.error : '');
                    break;
                }
                const report = payload.report;
                if (!report || typeof report !== 'object' || Array.isArray(report)
                    || !['copy', 'verifySource', 'verifyTarget', 'prepare', 'migrate', 'balances', 'ready', 'activated', 'failed'].includes(report.phase)
                    || typeof report.phaseLabel !== 'string'
                    || typeof report.table !== 'string'
                    || !['index', 'total', 'rows'].every(key => Number.isSafeInteger(report[key]) && report[key] >= 0)) {
                    throw new Error('Invalid upgrade report');
                }
                phase.textContent =
                    `${report.phaseLabel}: ${report.table} (${report.index} / ${report.total}) — ${report.rows}`;
                message.textContent = typeof payload.message === 'string' ? payload.message : '';
                if (report.phase === 'failed') {
                    stopped = true;
                    showError(null, message.textContent || message.dataset.failedHelp);
                    break;
                }
                if (['ready', 'activated'].includes(report.phase)) {
                    window.location.reload(); break;
                }
            }
        } catch {
            // Do not automatically replay an ambiguous POST. The server checks its pending-write marker.
            stopped = true;
            showError(status);
        } finally {
            running = false;
            button.disabled = stopped;
        }
    });
})();
