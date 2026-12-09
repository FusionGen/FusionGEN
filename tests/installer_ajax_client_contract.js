'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const installer = fs.readFileSync(path.join(__dirname, '../public/assets/installer/installer.js'), 'utf8');
const upgrade = fs.readFileSync(path.join(__dirname, '../public/assets/installer/upgrade.js'), 'utf8');
const failure = 'Request failed. Reload this step before trying again.';

class Element {
    constructor() {
        this.dataset = {}; this.attributes = {}; this.textContent = ''; this.hidden = false;
        this.classes = new Set(); this.handlers = {};
        this.classList = {add: value => this.classes.add(value), remove: value => this.classes.delete(value)};
    }
    setAttribute(name, value) { this.attributes[name] = value; }
    removeAttribute(name) { delete this.attributes[name]; }
    focus() { this.focused = true; }
    addEventListener(type, handler) { this.handlers[type] = handler; }
}
class Input extends Element { constructor(name, value, type = 'hidden') { super(); Object.assign(this, {name, value, type}); } }
class Button extends Element { constructor() { super(); this.disabled = false; } }
class Form extends Element {
    constructor() { super(); this.action = 'http://localhost/install/database'; this.method = 'post'; }
    matches(selector) { return selector === '[data-installer-form]'; }
}
const reply = (status, data, type = 'application/json', options = {}) => ({
    status, ok: status >= 200 && status < 300, redirected: false, url: 'http://localhost/install/database',
    headers: {get: () => type}, text: async () => data, json: async () => data, ...options,
});
const report = (phase = 'copy') => ({phase, phaseLabel: phase, table: 'fixture', index: 0, total: 1, rows: 0});
const progress = (phase = 'copy', overrides = {}) => reply(200, {report: report(phase), csrfHash: 'next', csrfName: 'csrf_next', ...overrides});

function fixture(source, responses, isUpgrade) {
    const calls = [], navigations = [], history = [], parsed = [];
    let reloads = 0, replacements = 0;
    const store = new Map([['fusiongen:installer:password-input', JSON.stringify({'/install/database': {password: 'fixture-secret'}})]]);
    const storage = {getItem: key => store.get(key) ?? null, setItem: (key, value) => store.set(key, value), removeItem: key => store.delete(key)};
    const body = new Element(); body.dataset.ajaxError = failure;
    const feedback = new Element(); feedback.classes.add('d-none');
    const button = new Button(), csrf = new Input('csrf_old', 'old'), password = new Input('password', 'fixture-secret', 'password');
    const form = new Form();
    const message = new Element(); message.dataset = {requestError: failure, failedHelp: 'Upgrade failed; inspect status.'};
    const phase = new Element(), reload = new Button(); reload.hidden = true;
    const shell = new Element(); shell.replaceWith = () => replacements++;
    const label = new Element(), spinner = new Element(); label.textContent = 'Save';
    button.querySelector = selector => selector === '[data-button-label]' ? label : spinner;
    form.querySelector = selector => selector === '[data-upgrade-csrf]' ? csrf : button;
    form.querySelectorAll = () => [password];
    form.checkValidity = () => true;
    form.getAttribute = () => isUpgrade ? '/install/upgrade/step' : form.action;
    const doc = {
        body, documentElement: {lang: 'en'}, title: 'Installer', handlers: {},
        querySelector(selector) {
            return ({'[data-installer-shell]': shell, '[data-ajax-feedback]': feedback,
                '[data-upgrade-run]': isUpgrade ? form : null, '[data-upgrade-message]': message,
                '[data-upgrade-phase]': phase, '[data-upgrade-reload]': reload,
                '[data-installer-alert]': feedback})[selector] ?? null;
        },
        querySelectorAll: selector => selector === '[data-installer-form]' ? [form] : [],
        importNode: node => node,
        addEventListener(type, handler) { this.handlers[type] = handler; },
    };
    class DOMParser {
        parseFromString(html) {
            parsed.push(html);
            return {querySelector: () => html === 'VALID_INSTALLER_SHELL' ? new Element() : null,
                title: 'Next step', documentElement: {lang: 'en'}, body: {dataset: {ajaxError: failure}}};
        }
    }
    class FormData {
        constructor() { this.values = new Map([[csrf.name, csrf.value]]); }
        set(name, value) { this.values.set(name, value); }
        get(name) { return this.values.get(name); }
    }
    const window = {
        location: {href: form.action, origin: 'http://localhost', assign: url => navigations.push(url), reload: () => reloads++},
        localStorage: storage, sessionStorage: storage,
        history: {pushState: (...args) => history.push(args)}, scrollTo() {}, addEventListener() {},
    };
    async function fetch(url, options) {
        calls.push({url, options, csrf: options.body?.get(csrf.name)});
        const next = responses.shift();
        if (next instanceof Error) throw next;
        if (typeof next === 'function') return next();
        assert.ok(next, 'Unexpected automatic request');
        return next;
    }
    // Expose the private request function only inside this test's VM, not production.
    const code = isUpgrade ? source : source.replace(/\}\)\(\);\s*$/, 'globalThis.requestPage = requestPage; })();');
    const context = {window, document: doc, fetch, URL, AbortController, DOMException, FormData, DOMParser,
        HTMLElement: Element, Element, HTMLInputElement: Input, HTMLButtonElement: Button, HTMLFormElement: Form,
        HTMLSelectElement: class extends Element {}, HTMLTextAreaElement: class extends Element {}};
    vm.runInNewContext(code, context);
    return {calls, navigations, history, parsed, body, feedback, button, csrf, password, message, phase, reload, store,
        replacements: () => replacements, reloads: () => reloads,
        request: () => context.requestPage(form.action, {method: 'POST', body: new FormData()}, true, new Map([['password', password.value]]), '/install/database'),
        submit: () => form.handlers.submit({preventDefault() {}}),
        submitForm: () => doc.handlers.submit({target: form, submitter: button, preventDefault() {}}),
    };
}

(async () => {
    const mainFailures = [
        reply(500, '<h1>PHP fatal: private detail</h1>', 'text/html'),
        reply(403, '<h1>CSRF denied</h1>', 'text/html'),
        reply(500, {}, 'application/json'), reply(403, {}, 'application/json'),
        reply(200, '{broken JSON', 'application/json'), reply(200, '{broken JSON', 'text/html'),
        reply(500, 'Gateway error', 'text/plain'), reply(204, '', null),
        reply(500, 'error page', 'text/html', {redirected: true}),
        new TypeError('Network disconnected'),
        new DOMException('Response body aborted', 'AbortError'),
        reply(200, '', 'text/html', {text: async () => { throw new TypeError('Response stream interrupted'); }}),
    ];
    for (const response of mainFailures) {
        const test = fixture(installer, [response], false);
        await test.request();
        assert.equal(test.calls.length, 1, 'Never replay a failed installer POST');
        assert.equal(test.feedback.classes.has('d-none'), false, 'Failure must be visible');
        assert.ok(test.feedback.textContent.includes(failure));
        if (response.status && response.status !== 200) assert.ok(test.feedback.textContent.includes(`HTTP ${response.status}`));
        assert.equal(test.feedback.focused, true);
        assert.equal(test.replacements(), 0, 'Keep the installer form instead of injecting raw server diagnostics');
        assert.equal(test.navigations.length, 0);
        assert.equal(test.body.attributes['aria-busy'], undefined);
        assert.equal(test.password.value, 'fixture-secret');
        assert.ok(test.store.get('fusiongen:installer:password-input').includes('fixture-secret'));
        assert.ok(!test.feedback.textContent.includes('private detail'));
    }
    let test = fixture(installer, [reply(422, 'VALID_INSTALLER_SHELL', 'text/html')], false);
    await test.request();
    assert.equal(test.replacements(), 1, 'Render normal field-validation responses');
    assert.ok(test.store.get('fusiongen:installer:password-input').includes('fixture-secret'));
    test = fixture(installer, [reply(200, 'VALID_INSTALLER_SHELL', 'text/html')], false);
    await test.request();
    assert.equal(test.replacements(), 1);
    assert.ok(!test.store.get('fusiongen:installer:password-input').includes('fixture-secret'));
    test = fixture(installer, [reply(200, 'LIVE_SITE', 'text/html', {redirected: true, url: 'http://localhost/'})], false);
    await test.request();
    assert.deepEqual(test.navigations, ['http://localhost/']);
    assert.equal(test.store.has('fusiongen:installer:password-input'), false);
    test = fixture(installer, [new TypeError('offline')], false);
    test.submitForm();
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(test.button.disabled, false, 'Form submit spinner must reset on network failure');
    let rejectOld;
    test = fixture(installer, [() => new Promise((_, reject) => { rejectOld = reject; }), reply(200, 'VALID_INSTALLER_SHELL', 'text/html')], false);
    const oldRequest = test.request();
    await test.request();
    rejectOld(new DOMException('Superseded navigation', 'AbortError'));
    await oldRequest;
    assert.equal(test.feedback.classes.has('d-none'), true, 'An intentional superseded request must not overwrite the new page with an error');

    const upgradeFailures = [
        reply(500, '<h1>private diagnostic</h1>', 'text/html'), reply(403, 'Forbidden', 'text/html'),
        reply(500, {error: 'Upgrade unavailable.'}), reply(403, {error: 'Session expired.', csrfHash: 'fresh', csrfName: 'fresh_csrf'}),
        reply(200, null), reply(200, []), reply(200, {}), reply(200, {report: {phase: 'copy'}}),
        reply(200, {report: {...report(), phase: 'unknown'}}), reply(200, {report: {...report(), rows: 'invalid'}}),
        reply(200, null, 'application/json', {json: async () => { throw new SyntaxError('Broken JSON'); }}),
        new TypeError('Network disconnected'),
        new DOMException('Response body aborted', 'AbortError'),
        reply(200, null, 'application/json', {json: async () => { throw new TypeError('Connection cut during body'); }}),
    ];
    for (const response of upgradeFailures) {
        const test = fixture(upgrade, [response], true);
        await test.submit();
        assert.equal(test.calls.length, 1, 'Never replay an ambiguous upgrade POST');
        assert.equal(test.reloads(), 0, 'Do not hide failures by automatically reloading');
        assert.ok(test.message.textContent.includes(failure));
        if (response.status) assert.ok(test.message.textContent.includes(`HTTP ${response.status}`));
        assert.equal(test.message.focused, true);
        assert.equal(test.reload.hidden, false);
        assert.equal(test.button.disabled, true, 'Check persisted status before another mutation');
        assert.ok(!test.message.textContent.includes('private diagnostic'));
        if (response.status === 403 && response.headers.get() === 'application/json') {
            assert.equal(test.csrf.value, 'fresh'); assert.equal(test.csrf.name, 'fresh_csrf');
            assert.ok(test.message.textContent.includes('Session expired.'));
        }
        test.reload.handlers.click();
        assert.equal(test.reloads(), 1, 'Reload only on an explicit user action');
        assert.equal(test.calls.length, 1);
    }
    test = fixture(upgrade, [progress('copy'), new TypeError('offline')], true);
    await test.submit();
    assert.equal(test.calls.length, 2);
    assert.ok(!test.message.textContent.includes('HTTP 200'), 'Do not reuse the previous response status for a later network error');
    assert.equal(test.reloads(), 0);
    for (const state of ['copy', 'verifySource', 'verifyTarget', 'prepare', 'migrate', 'balances']) {
        test = fixture(upgrade, [progress(state), progress('ready')], true);
        await test.submit();
        assert.equal(test.calls.length, 2); assert.equal(test.calls[1].csrf, 'next');
        assert.equal(test.reloads(), 1, 'Successful completion still shows the activation page');
    }
    test = fixture(upgrade, [progress('failed', {message: 'Copy failed safely.'})], true);
    await test.submit();
    assert.ok(test.message.textContent.includes('Copy failed safely.'));
    assert.equal(test.button.disabled, true); assert.equal(test.reloads(), 0);
    let finish;
    test = fixture(upgrade, [() => new Promise(resolve => { finish = resolve; })], true);
    const pending = test.submit();
    await test.submit();
    assert.equal(test.calls.length, 1, 'Double submit must not start another upgrade loop');
    finish(progress('ready')); await pending;
    console.log('Installer AJAX client contract passed: 500/403, broken JSON, invalid payloads, network/body disconnects, visible errors, preserved input, CSRF, no replay, manual recovery and happy paths.');
})().catch(error => { console.error(error); process.exitCode = 1; });
