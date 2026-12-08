'use strict';

(() => {
    const script = document.currentScript;
    if (!script || !script.dataset.backupTicketUrl || !script.dataset.backupRunUrl || window.FusionDatabaseBackupWorker) return;
    window.FusionDatabaseBackupWorker = true;
    let ticketUrl, runUrl;
    try {
        ticketUrl = new URL(script.dataset.backupTicketUrl, window.location.href);
        runUrl = new URL(script.dataset.backupRunUrl, window.location.href);
        if ([ticketUrl, runUrl].some(url => url.origin !== window.location.origin || !/^https?:$/.test(url.protocol))) return;
    } catch { return; }
    let running = false;
    const run = async () => {
        if (running) return;
        running = true;
        try {
            if (document.hidden) return;
            // No account/session cookie and no rotating form CSRF token is used by this maintenance transport.
            const headers = {'X-Requested-With': 'XMLHttpRequest'};
            const response = await fetch(ticketUrl.href, {cache: 'no-store', credentials: 'omit', headers});
            if (!response.ok || response.status === 204) return;
            const result = await response.json();
            if (typeof result.ticket !== 'string' || !/^[0-9]{10}\.[a-f0-9]{64}\.[a-f0-9]{64}$/.test(result.ticket)) return;
            await fetch(runUrl.href, {method: 'POST', credentials: 'omit', keepalive: true, headers,
                body: new URLSearchParams({ticket: result.ticket})});
        } catch {
            // Backup errors belong to the operator's logs/status, never to the visitor's page.
        } finally {
            running = false;
            window.setTimeout(run, 60000);
        }
    };
    if (document.readyState === 'complete') window.setTimeout(run, 500);
    else window.addEventListener('load', () => window.setTimeout(run, 500), {once: true});
})();
