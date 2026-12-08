'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require('node:path').join(__dirname, '../modules/sidebox_status/Assets/js/sidebox.js'), 'utf8');

async function fixture(seconds, autoRefresh = true) {
    class Element {
        constructor() { this.dataset = {}; this.hidden = false; this.textContent = 'unchanged'; }
    }
    const uptime = new Element();
    uptime.dataset.uptimeSeconds = seconds;
    const error = new Element();
    const target = new Element();
    target.children = [];
    target.querySelectorAll = (selector) => {
        assert.equal(selector, '[data-sidebox-status-uptime]', 'Native script must not require a theme selector');
        return target.children;
    };
    target.querySelector = () => null;
    target.replaceChildren = (...nodes) => { target.children = nodes; };
    const container = new Element();
    container.dataset = {refreshUrl: '/sidebox_status/refresh?id=1', refreshInterval: '30', autoRefresh: autoRefresh ? '1' : '0'};
    container.querySelector = (selector) => selector.endsWith('content]') ? target : error;
    const timers = [];
    const calls = [];
    let now = 1_000_000_000;
    vm.runInNewContext(source, {
        document: {querySelectorAll: () => [container]}, HTMLElement: Element,
        window: {setInterval(callback, delay) { timers.push({callback, delay}); }},
        Date: class extends Date { static now() { return now; } },
        DOMParser: class { parseFromString() { return {body: {childNodes: [uptime]}}; } },
        async fetch(url, options) {
            calls.push({url, options});
            return {ok: true, text: async () => '<span>fixture</span>'};
        },
    });
    // Flush the initial asynchronous fragment fetch and render.
    await new Promise((resolve) => setImmediate(resolve));
    return {uptime, timers, calls, error, tick() {
        now += 1000;
        timers.find((timer) => timer.delay === 1000).callback();
    }};
}

(async () => {
    for (const [seconds, expected] of [['0', '0m 1s'], ['3661', '1h 1m 2s'], ['90061', '1d 1h 1m 2s']]) {
        const test = await fixture(seconds);
        assert.deepEqual(test.timers.map((timer) => timer.delay), [1000, 30000]);
        assert.equal(test.calls[0].options.credentials, 'same-origin');
        assert.equal(test.calls[0].options.cache, 'no-store');
        assert.equal(test.error.hidden, true);
        test.tick();
        assert.equal(test.uptime.textContent, expected);
    }
    for (const invalid of ['invalid', '-1', '']) {
        const test = await fixture(invalid, false);
        test.tick();
        assert.equal(test.uptime.textContent, 'unchanged');
        assert.deepEqual(test.timers.map((timer) => timer.delay), [1000]);
    }
    console.log('Status uptime client contract passed (native selector, ticking, refresh policy and invalid data).');
})().catch((error) => { console.error(error); process.exitCode = 1; });
