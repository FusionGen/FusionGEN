'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = fs.readFileSync(path.join(__dirname, '../themes/admin/Assets/js/admin.js'), 'utf8');

function fixture(module, operation, action = '/admin/modules', response = null) {
    class Element { constructor() { this.dataset = {}; } }
    class Input extends Element {
        constructor(name, value) { super(); this.name = name; this.value = value; }
        toString() { return '[object HTMLInputElement]'; }
    }
    class Button extends Element {
        constructor() { super(); this.name = ''; this.disabled = false; }
    }
    const csrf = new Input('csrf_test_name', 'old-token');
    const operationField = new Input('action', operation);
    class Form extends Element {
        constructor() {
            super();
            this.method = 'post';
            // Browsers expose the named input instead of the native action property.
            this.action = operationField;
            this.fields = [csrf, new Input('module', module), operationField];
            this.managed = false;
        }
        getAttribute(name) { return name === 'action' ? action : null; }
        querySelector() { return null; }
        matches() { return this.managed; }
    }
    class FormData {
        constructor(form) { this.data = new Map(form.fields.map((field) => [field.name, field.value])); }
        get(key) { return this.data.get(key); }
        append(key, value) { this.data.set(key, value); }
    }
    const handlers = new Map();
    const body = new Element();
    body.dataset = {csrfName: csrf.name, actionSucceeded: 'Saved', actionFailed: 'Failed'};
    const document = {
        body, documentElement: new Element(),
        querySelector: () => null,
        querySelectorAll: (selector) => selector === 'input[type="hidden"]' ? [csrf] : [],
        addEventListener(type, handler) {
            if (!handlers.has(type)) handlers.set(type, []);
            handlers.get(type).push(handler);
        },
    };
    const calls = [];
    const alerts = [];
    const window = {
        location: {href: 'https://cms.example/admin/modules', origin: 'https://cms.example', hash: ''},
        matchMedia: () => ({matches: false}),
        alert: (message) => alerts.push(message),
        async fetch(url, options) {
            calls.push({url, options});
            if (response instanceof Error) throw response;
            if (response) return response;
            return {
                ok: true,
                headers: {get: (name) => name === 'content-type' ? 'application/json' : null},
                json: async () => ({ok: true, message: 'Saved', csrfName: csrf.name, csrfHash: 'fresh-token'}),
            };
        },
    };
    class Doc { constructor() { this.body = {dataset: {}, textContent: 'PRIVATE PHP DIAGNOSTIC'}; } querySelector() { return null; } }
    window.DOMParser = class { parseFromString() { return new Doc(); } };
    vm.runInNewContext(source, {
        window, document, URL, FormData, Document: Doc,
        HTMLElement: Element, HTMLFormElement: Form, HTMLInputElement: Input, HTMLButtonElement: Button,
        HTMLSelectElement: Element, HTMLAnchorElement: Element, HTMLOptionElement: Element,
    });
    handlers.get('DOMContentLoaded').forEach((handler) => handler());
    const form = new Form();
    const button = new Button();
    return {form, button, calls, alerts, csrf, async submit() {
        let prevented = false;
        const event = {target: form, submitter: button, preventDefault() { prevented = true; }};
        for (const handler of handlers.get('submit')) await handler(event);
        return prevented;
    }};
}

(async () => {
    for (const module of ['news', 'pvp_statistics', 'realm_statistics', 'sidebox_topvoters', 'example-module']) {
        for (const operation of ['enable', 'disable']) {
            const test = fixture(module, operation);
            assert.equal(await test.submit(), true);
            assert.equal(test.calls.length, 1);
            const {url, options} = test.calls[0];
            assert.equal(url, 'https://cms.example/admin/modules', `${module}: must not stringify the action input`);
            assert.equal(options.method, 'POST');
            assert.equal(options.credentials, 'same-origin');
            assert.equal(options.body.get('module'), module);
            assert.equal(options.body.get('action'), operation);
            assert.equal(options.body.get('csrf_test_name'), 'old-token');
            assert.equal(test.csrf.value, 'fresh-token');
            assert.equal(test.button.disabled, false);
            assert.equal(test.form.dataset.ajaxSubmitting, 'no');
            assert.deepEqual(test.alerts, ['Saved']);
        }
    }
    for (const action of [null, '', 'modules']) {
        const test = fixture('pvp_statistics', 'enable', action);
        await test.submit();
        assert.equal(test.calls[0].url, 'https://cms.example/admin/modules');
    }
    const external = fixture('pvp_statistics', 'enable', 'https://example.com/admin/modules');
    assert.equal(await external.submit(), false);
    assert.equal(external.calls.length, 0, 'Do not AJAX-submit to another origin');
    for (const mode of ['managed', 'off', 'pending']) {
        const test = fixture('pvp_statistics', 'enable');
        if (mode === 'managed') test.form.managed = true;
        if (mode === 'off') test.form.dataset.ajax = 'off';
        if (mode === 'pending') test.form.dataset.ajaxSubmitting = 'yes';
        assert.equal(await test.submit(), mode === 'pending');
        assert.equal(test.calls.length, 0);
    }
    for (const response of [
        ...[403, 500].map(status => ({ok: false, status, headers: {get: () => 'application/json'}, json: async () => ({message: 'Denied'})})),
        {ok: true, headers: {get: () => 'application/json'}, json: async () => ({})},
        {ok: false, status: 500, headers: {get: () => 'text/html'}, text: async () => 'PRIVATE PHP DIAGNOSTIC'},
        {ok: false, status: 403, headers: {get: () => 'text/plain'}, text: async () => 'Forbidden'},
        {ok: true, headers: {get: () => 'application/json'}, json: async () => { throw new SyntaxError('Malformed JSON'); }},
        new TypeError('Network disconnected'),
    ]) {
        const test = fixture('example', 'enable', '/admin/modules', response);
        await test.submit();
        assert.equal(test.calls.length, 1, 'Do not replay rejected or ambiguous POSTs');
        assert.equal(test.alerts.length, 1);
        assert.ok(test.alerts[0].length > 0);
        assert.ok(!test.alerts[0].includes('PRIVATE PHP DIAGNOSTIC'));
        assert.equal(test.button.disabled, false);
        assert.equal(test.form.dataset.ajaxSubmitting, 'no');
    }
    console.log('Admin form submit contract passed (named action input, module toggles, CSRF refresh and request guards).');
})().catch((error) => { console.error(error); process.exitCode = 1; });
