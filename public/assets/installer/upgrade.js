(() => {
    'use strict';
    const form = document.querySelector('[data-upgrade-run]');
    if (!(form instanceof HTMLFormElement)) return;
    let running = false;
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (running) return;
        running = true;
        const button = form.querySelector('button');
        const field = form.querySelector('[data-upgrade-csrf]');
        const message = document.querySelector('[data-upgrade-message]');
        button.disabled = true;
        try {
            for (;;) {
                const response = await fetch(form.getAttribute('action'), {
                    method: 'POST', credentials: 'same-origin', cache: 'no-store',
                    headers: {'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json'},
                    body: new FormData(form),
                });
                if (!response.headers.get('content-type')?.includes('application/json')) {
                    window.location.reload(); return;
                }
                const payload = await response.json();
                if (typeof payload.csrfHash === 'string') field.value = payload.csrfHash;
                if (typeof payload.csrfName === 'string') field.name = payload.csrfName;
                if (!response.ok || payload.error) {
                    message.textContent = payload.error || String(response.status); break;
                }
                const report = payload.report;
                document.querySelector('[data-upgrade-phase]').textContent =
                    `${report.phaseLabel}: ${report.table} (${report.index} / ${report.total}) — ${report.rows}`;
                message.textContent = payload.message || '';
                if (['ready', 'activated', 'failed'].includes(report.phase)) {
                    window.location.reload(); break;
                }
            }
        } catch {
            // Do not automatically replay an ambiguous POST. The server checks its pending-write marker.
            window.location.reload();
        } finally {
            running = false;
            button.disabled = false;
        }
    });
})();
