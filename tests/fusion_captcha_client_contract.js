'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('public/assets/fusiongen/js/fusion-captcha.js', 'utf8');
class Element {
    constructor() { this.dataset = {}; this.listeners = {}; }
    addEventListener(name, callback) { this.listeners[name] = callback; }
}
class Input extends Element { value = ''; }
class Button extends Element {}
class Form extends Element { querySelector() { return element; } }
const field = new Input(), status = new Element(), retry = new Button(), form = new Form();
const element = new Element();
element.dataset = {action: 'register', challengeUrl: '/challenge', redeemUrl: '/redeem', workerUrl: '/worker'};
element.closest = () => form;
element.querySelector = selector => selector.includes('response') ? field : selector.includes('status') ? status : retry;
let now = 10000, issued = 0, redeemed = 0, failNext = false;
let workerDelay = false;
const workers = [];
class Worker {
    constructor() { this.listeners = {}; workers.push(this); }
    addEventListener(name, callback) { this.listeners[name] = callback; }
    terminate() { this.terminated = true; }
    postMessage() { if (!workerDelay) queueMicrotask(() => this.listeners.message({data: {nonce: 'unit-fixture'}})); }
}
const window = {location: new URL('http://localhost/register'), FusionFormRequest: {
    async fetch(f, url) {
        assert.equal(f, form);
        if (failNext) { failNext = false; throw new Error('network'); }
        const body = url === '/challenge'
            ? {challenge: {id: String(++issued)}} : {token: 'token-' + ++redeemed, tokenExpiresIn: 600};
        return new Response(JSON.stringify(body));
    },
}};
vm.runInNewContext(source, {
    window, document: {querySelectorAll: () => []}, URL, URLSearchParams,
    HTMLElement: Element, HTMLFormElement: Form, HTMLInputElement: Input, HTMLButtonElement: Button,
    Worker, Date: {now: () => now},
});
const tick = () => new Promise(resolve => setImmediate(resolve));
(async () => {
    assert.equal(await window.FusionCaptcha.prepare(form), true);
    assert.equal(issued, 1); assert.equal(field.value, 'token-1');
    assert.equal(await window.FusionCaptcha.prepare(form), true); assert.equal(issued, 1);
    now += 600000;
    assert.equal(await window.FusionCaptcha.prepare(form), true);
    assert.equal(issued, 2); assert.equal(field.value, 'token-2', 'expired token must be replaced');
    field.value = '';
    failNext = true;
    assert.equal(await window.FusionCaptcha.prepare(form), false);
    assert.equal(await window.FusionCaptcha.prepare(form), true, 'failed settled promise must not block recovery');
    field.value = ''; workerDelay = true;
    const a = window.FusionCaptcha.prepare(form), b = window.FusionCaptcha.prepare(form);
    await tick();
    const current = workers.at(-1), count = issued;
    current.listeners.message({data: {nonce: 'unit-fixture'}});
    assert.deepEqual(await Promise.all([a, b]), [true, true]);
    assert.equal(issued, count, 'parallel prepares share work');
    field.value = '';
    const cancelled = window.FusionCaptcha.prepare(form);
    await tick();
    window.FusionCaptcha.reset(form);
    await tick();
    assert.equal(await cancelled, false);
    workers.at(-1).listeners.message({data: {nonce: 'unit-fixture'}});
    assert.equal(await window.FusionCaptcha.prepare(form), true);
    console.log('FusionCaptcha client contract passed: expiry, recovery, shared work, cancellation.');
})().catch(error => { console.error(error); process.exitCode = 1; });
