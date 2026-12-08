'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('public/assets/fusiongen/js/database-backups.js', 'utf8');
const token = '1800000000.' + 'a'.repeat(64) + '.' + 'b'.repeat(64);
async function scenario({hidden = false, crossOrigin = false, forged = false, empty = false, network = false, loading = false} = {}) {
    const calls = [], timers = [], listeners = {};
    const script = {dataset: {backupTicketUrl: crossOrigin ? 'https://foreign.invalid/ticket' : '/maintenance/database-backups/ticket', backupRunUrl: '/maintenance/database-backups/run'}};
    const context = vm.createContext({URL, URLSearchParams,
        document: {currentScript: script, hidden, readyState: loading ? 'loading' : 'complete'},
        window: {location: new URL('http://localhost/news'), setTimeout(callback, delay) { timers.push({callback, delay}); }, addEventListener(name, callback) { listeners[name] = callback; }},
        async fetch(url, options) {
            calls.push({url, options});
            assert.equal(options.credentials, 'omit');
            assert.equal(options.headers['X-Requested-With'], 'XMLHttpRequest');
            if (network) throw new Error('offline');
            if (!options.method) return {ok: true, status: empty ? 204 : 200, json: async () => ({ticket: forged ? 'invalid' : token})};
            assert.equal(options.method, 'POST'); assert.equal(options.keepalive, true);
            assert.deepEqual([...options.body.keys()], ['ticket']);
            assert.equal(options.body.get('ticket'), token);
            return {ok: true};
        },
    });
    vm.runInContext(source, context);
    if (crossOrigin) { assert.equal(timers.length, 0); return; }
    if (loading) { assert.equal(timers.length, 0); listeners.load(); }
    const initial = timers.shift();
    assert.equal(initial.delay, 500);
    await initial.callback();
    assert.equal(calls.length, hidden ? 0 : (forged || empty || network ? 1 : 2));
    assert.equal(timers.at(-1).delay, 60000, 'Polling must remain bounded and non-blocking');
    const before = timers.length;
    vm.runInContext(source, context);
    assert.equal(timers.length, before, 'Duplicate script installed another poller');
}
(async () => {
    for (const options of [{}, {hidden: true}, {crossOrigin: true}, {forged: true}, {empty: true}, {network: true}, {loading: true}]) await scenario(options);
    for (const forbidden of ['innerHTML', 'eval(', 'document.write(', 'csrfHash']) assert.ok(!source.includes(forbidden));
    console.log('No-cron browser worker contract passed: deferred/visible-only polling, same-origin URLs, no cookies/CSRF rotation, signed ticket only.');
})().catch(error => { console.error(error); process.exitCode = 1; });
