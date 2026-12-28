'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require('node:path').join(__dirname, '../modules/admin/Assets/js/access.js'), 'utf8');

const state = (hash = 'latest', overrides = {}) => ({
    status: 'success', accountId: 7, configured: false,
    csrfName: 'csrf_test_name', csrfHash: hash, ...overrides,
});
const reply = (status, payload) => ({status, ok: status >= 200 && status < 300, json: async () => payload});
const success = () => reply(200, {status: 'success', redirect: '/admin'});
const stale = () => reply(403, {status: 'csrf_expired', message: 'Token expired.'});

function fixture(responses) {
    class Element {
        constructor() { this.attributes = {}; this.hidden = true; this.textContent = ''; }
        setAttribute(key, value) { this.attributes[key] = value; }
        removeAttribute(key) { delete this.attributes[key]; }
    }
    class Input extends Element {
        constructor(name, value) { super(); this.name = name; this.value = value; }
    }
    class Button extends Element {}
    class Form extends Element {
        constructor() {
            super();
            this.action = 'http://localhost/admin/access';
            this.dataset = {
                tokenUrl: '/admin/access/token', restartUrl: '/admin', accountId: '7', configured: '0',
                requestFailed: 'Request failed.', sessionExpired: 'Session expired.',
            };
        }
        querySelector(selector) { return selector.includes('button') ? button : csrf; }
        querySelectorAll() { return [pin, password]; }
        reportValidity() { return true; }
        addEventListener(type, handler) { if (type === 'submit') this.submitHandler = handler; }
    }
    const button = new Button();
    const csrf = new Input('csrf_test_name', 'old');
    const pin = new Input('pin', 'fixture-pin');
    const password = new Input('current_password', 'fixture-password');
    const form = new Form();
    const error = new Element();
    const calls = [];
    const navigations = [];
    const listeners = {};
    const window = {
        addEventListener(type, handler) { listeners[type] = handler; },
        location: {href: 'http://localhost/admin/access', origin: 'http://localhost', assign: (url) => navigations.push(url)},
        setTimeout: () => 1, clearTimeout: () => {},
        async fetch(url, options) {
            calls.push({url, method: options.method || 'GET', hash: options.body?.get('csrf_test_name'), options});
            const next = responses.shift();
            if (next instanceof Error) { throw next; }
            if (typeof next === 'function') { return next(); }
            if (!next) { throw new Error('Unexpected request'); }
            return next;
        },
    };
    class FormData {
        constructor() { this.data = new Map([[csrf.name, csrf.value], [pin.name, pin.value]]); }
        get(key) { return this.data.get(key); }
    }
    vm.runInNewContext(source, {
        window, document: {querySelector: (selector) => selector.includes('form') ? form : error},
        HTMLFormElement: Form, HTMLElement: Element, HTMLInputElement: Input, HTMLButtonElement: Button,
        FormData, URL, AbortController,
    });
    return {form, error, button, csrf, pin, password, calls, navigations, listeners,
        submit: () => form.submitHandler({preventDefault() {}})};
}

(async () => {
    let test = fixture([reply(200, state()), success()]);
    await test.submit();
    assert.deepEqual(test.calls.map((call) => call.method), ['GET', 'POST']);
    assert.equal(test.calls[1].hash, 'latest');
    assert.equal(test.calls[1].options.credentials, 'same-origin');
    assert.equal(test.calls[0].options.cache, 'no-store');
    assert.deepEqual(test.navigations, ['http://localhost/admin']);
    assert.equal(test.error.hidden, true, 'Successful unlock must not display a session-expired message');

    // A concurrent POST between preflight and submit: re-fetch once, never reuse the old hash.
    test = fixture([reply(200, state('first')), stale(), reply(200, state('second')), success()]);
    await test.submit();
    assert.deepEqual(test.calls.map((call) => call.method), ['GET', 'POST', 'GET', 'POST']);
    assert.deepEqual(test.calls.filter((call) => call.method === 'POST').map((call) => call.hash), ['first', 'second']);

    test = fixture([reply(200, state()), stale(), reply(200, state()), stale()]);
    await test.submit();
    assert.equal(test.calls.length, 4);
    assert.equal(test.error.textContent, 'Token expired.');
    assert.equal(test.button.disabled, false);

    for (const rejection of [
        reply(422, {errors: {pin: 'Incorrect PIN.'}, csrfHash: 'after-validation'}),
        reply(429, {errors: {pin: 'Too many attempts.'}}),
        reply(403, {status: 'error', message: 'Forbidden.'}),
        reply(500, {status: 'error', message: 'Server error.'}),
        new Error('Connection lost after processing'),
        {status: 403, ok: false, json: async () => { throw new Error('HTML error response'); }},
    ]) {
        test = fixture([reply(200, state()), rejection]);
        await test.submit();
        assert.equal(test.calls.length, 2, 'Never replay validation, authorization, throttling, or ambiguous errors');
        assert.equal(test.error.hidden, false);
        assert.equal(test.button.disabled, false);
        assert.equal(test.navigations.length, 0);
    }
    test = fixture([reply(401, {redirect: '/login'})]);
    await test.submit();
    assert.equal(test.calls.length, 1);
    assert.equal(test.pin.value, '');
    assert.equal(test.password.value, '');
    assert.deepEqual(test.navigations, ['http://localhost/login']);

    for (const changes of [{accountId: 8}, {configured: true}]) {
        test = fixture([reply(200, state('new', changes))]);
        await test.submit();
        assert.equal(test.calls.length, 1, 'Do not submit credentials for a changed account or PIN setup state');
        assert.equal(test.pin.value, '');
        assert.deepEqual(test.navigations, ['http://localhost/admin']);
    }
    test = fixture([reply(409, {status: 'admin_access_expired', redirect: '/admin', message: 'Session expired.'})]);
    await test.submit();
    assert.equal(test.calls.length, 1);
    assert.deepEqual(test.navigations, ['http://localhost/admin']);

    test = fixture([reply(200, state()), reply(401, {redirect: '/login'})]);
    await test.submit();
    assert.equal(test.calls.length, 2, 'Session loss after preflight must not replay PIN');
    assert.deepEqual(test.navigations, ['http://localhost/login']);

    test = fixture([reply(200, state()), reply(200, {status: 'success', redirect: 'https://attacker.invalid/'})]);
    await test.submit();
    assert.equal(test.navigations.length, 0);
    assert.equal(test.error.textContent, 'Request failed.');
    test = fixture([]);
    test.form.dataset.tokenUrl = 'https://attacker.invalid/token';
    await test.submit();
    assert.equal(test.calls.length, 0, 'Do not send credentials or fetch tokens from another origin');

    let resolvePreflight;
    test = fixture([() => new Promise((resolve) => { resolvePreflight = resolve; }), success()]);
    const firstSubmit = test.submit();
    await test.submit();
    assert.equal(test.calls.length, 1, 'Double click must not create a second request');
    resolvePreflight(reply(200, state()));
    await firstSubmit;
    assert.equal(test.calls.length, 2);

    assert.equal(test.button.disabled, true, 'Keep the button locked until the redirect finishes');
    assert.equal(test.form.attributes['aria-busy'], 'true');
    await test.submit();
    assert.equal(test.calls.length, 2, 'A submit during navigation must not reach the server');
    test.listeners.pageshow({persisted: true});
    assert.equal(test.button.disabled, false);
    assert.equal(test.form.attributes['aria-busy'], undefined);

    let finish;
    test = fixture([reply(200, state()), () => new Promise(resolve => { finish = resolve; })]);
    const pending = test.submit();
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(test.button.disabled, true);
    await test.submit();
    assert.equal(test.calls.length, 2);
    finish(reply(422, {errors: {pin: 'Try again'}}));
    await pending;
    assert.equal(test.button.disabled, false);
    assert.equal(test.error.textContent, 'Try again');

    console.log('ACP PIN client contract passed (fresh token, bounded race recovery, errors, identity/session changes, double click).');
})().catch((error) => { console.error(error); process.exitCode = 1; });
