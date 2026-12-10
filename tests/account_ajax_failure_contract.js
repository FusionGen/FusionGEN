'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const read = file => fs.readFileSync(path.join(__dirname, '..', file), 'utf8');
class Element {
    constructor() {
        this.dataset = {}; this.listeners = {}; this.textContent = ''; this.hidden = false; this.attributes = {};
        this.children = []; this.classes = new Set(); this.isConnected = true;
        this.classList = {add: x => this.classes.add(x), remove: x => this.classes.delete(x), contains: x => this.classes.has(x)};
    }
    addEventListener(name, fn) { this.listeners[name] = fn; }
    setAttribute(name, value) { this.attributes[name] = value; }
    removeAttribute(name) { delete this.attributes[name]; }
    querySelector(selector) { return this.selectors?.[selector] ?? null; }
    querySelectorAll(selector) { return this.lists?.[selector] ?? []; }
    replaceChildren(...children) { this.children = children; }
    append(...children) { this.children.push(...children); }
    prepend(...children) { this.children.unshift(...children); }
    get childElementCount() { return this.children.length; }
    focus() { this.focused = true; }
    contains() { return false; }
    closest() { return this; }
    matches() { return true; }
}
class Input extends Element { constructor(name = '', value = '') { super(); this.name = name; this.value = value; this.type = 'hidden'; } }
class Button extends Element { constructor() { super(); this.name = ''; this.value = '2'; this.disabled = false; } }
class Form extends Element {
    constructor() {
        super(); this.id = 'ucp-profile-form'; this.action = 'http://localhost/ucp/settings/profile'; this.method = 'post';
        this.dataset = {unavailable: 'Unavailable', invalid: 'Invalid avatar', autofillFailed: 'Autofill unavailable'};
        this.button = new Button(); this.csrf = new Input('csrf_test_name', 'old'); this.error = new Element();
        this.selectors = {'button[type="submit"]': this.button, 'input[type="hidden"]': this.csrf, '[data-totp-error]': this.error};
    }
    getAttribute(name) { return name === 'action' ? this.action : null; }
    reportValidity() { return true; }
}
class Data extends URLSearchParams { constructor() { super({csrf_test_name: 'fixture'}); } }
const reply = (status, payload, type = 'application/json') => ({status, ok: status >= 200 && status < 300,
    headers: {get: () => type}, json: async () => payload, text: async () => typeof payload === 'string' ? payload : JSON.stringify(payload)});
const failures = () => [reply(500, {}), reply(403, {message: 'Session expired', csrfHash: 'fresh'}),
    reply(422, {errors: {unknown_field: 'Unavailable'}}), reply(200, null), reply(200, {}),
    {ok: false, status: 500, json: async () => { throw new SyntaxError('HTML instead of JSON'); }},
    new TypeError('Network disconnected'), new DOMException('Response body interrupted', 'AbortError')];
const flush = () => new Promise(resolve => setImmediate(resolve));

function base(responses) {
    const form = new Form(), status = new Element(), table = new Element(), input = new Input('recipient', 'Fixture');
    const callbacks = [], calls = [], navigations = [];
    const nodes = {}, lists = {}, ids = {};
    const body = new Element(); body.dataset = {actionFailed: 'Request failed', accountTableError: 'Table unavailable', mailQueueError: 'Mail queue unavailable'};
    const doc = {body, documentElement: new Element(), listeners: {},
        querySelector: key => nodes[key] ?? null, querySelectorAll: key => lists[key] ?? [], getElementById: key => ids[key] ?? null,
        addEventListener(name, fn) { this.listeners[name] = fn; },
        createElement(tag) { return tag === 'button' ? new Button() : new Element(); }, importNode: node => node};
    const window = {location: {href: 'http://localhost/admin/accounts', origin: 'http://localhost', hash: '', assign: url => navigations.push(url)},
        setTimeout: fn => { callbacks.push(fn); return callbacks.length; }, clearTimeout() {},
        addEventListener() {}, matchMedia: () => ({matches: false}), history: {pushState() {}, replaceState() {}}};
    async function fetch(url, options) {
        calls.push({url, options});
        const next = responses.shift();
        if (next instanceof Error) throw next;
        if (typeof next === 'function') return next();
        assert.ok(next, 'Unexpected automatic request'); return next;
    }
    window.fetch = fetch;
    window.FusionFormRequest = {fetch: (_, url, options) => fetch(url, options)};
    const context = {window, document: doc, fetch, URL, URLSearchParams, AbortController, DOMException, CSS: {escape: x => x},
        FormData: Data, HTMLElement: Element, Element, HTMLInputElement: Input, HTMLButtonElement: Button, HTMLFormElement: Form,
        HTMLSelectElement: class extends Element {}, HTMLTextAreaElement: class extends Element {}, HTMLUListElement: Element,
        HTMLAnchorElement: class extends Element {}, HTMLOptionElement: class extends Element {}};
    return {form, status, table, input, callbacks, calls, navigations, body, doc, nodes, lists, ids, window, context,
        run: source => vm.runInNewContext(source, context)};
}

(async () => {
    for (const client of ['settings', 'security', 'avatar']) {
        for (const failure of failures()) {
            const test = base([failure]);
            test.lists['#ucp-profile-form, #ucp-password-form, #ucp-delete-account-form'] = [test.form];
            test.lists['form[data-totp-form]'] = client === 'security' ? [test.form] : [];
            test.ids['ucp-global-status'] = test.status; test.ids['ucp-avatar-status'] = test.status;
            test.ids['ucp-avatar-form'] = test.form;
            test.form.lists = {'button[type="submit"]': [test.form.button], '.ucp-avatar': [test.form.button]};
            test.run(read(`modules/ucp/Assets/js/${client}.js`));
            await test.form.listeners.submit({preventDefault() {}, submitter: test.form.button});
            const message = client === 'security' ? test.form.error.textContent : test.status.textContent;
            assert.ok(message.length > 0, `${client}: error must be visible`);
            assert.equal(test.calls.length, 1, `${client}: must not replay a failed POST`);
            assert.equal(test.form.button.disabled, false);
            assert.equal(test.navigations.length, 0);
            assert.equal(test.form.button.classes.has('selected'), false);
        }
        // Successful responses still navigate or select the avatar.
        const success = base([reply(200, client === 'avatar' ? {status: 'success', message: 'Saved'} : {redirect: '/ucp'})]);
        success.lists['#ucp-profile-form, #ucp-password-form, #ucp-delete-account-form'] = [success.form];
        success.lists['form[data-totp-form]'] = client === 'security' ? [success.form] : [];
        success.ids['ucp-global-status'] = success.status; success.ids['ucp-avatar-status'] = success.status; success.ids['ucp-avatar-form'] = success.form;
        success.form.lists = {'button[type="submit"]': [success.form.button], '.ucp-avatar': [success.form.button]};
        success.run(read(`modules/ucp/Assets/js/${client}.js`));
        await success.form.listeners.submit({preventDefault() {}, submitter: success.form.button});
        assert.ok(client === 'avatar' ? success.form.button.classes.has('selected') : success.navigations.includes('/ucp'));
    }
    for (const failure of failures()) {
        const test = base([failure]);
        test.ids['vote-admin-form'] = test.form; test.ids['vote-admin-status'] = test.status;
        const name = new Input(), image = new Input();
        test.form.elements = {namedItem: key => key === 'vote_url' ? test.input : key === 'vote_sitename' ? name : image};
        test.run(read('modules/vote/Assets/js/admin.js'));
        await test.input.listeners.change();
        assert.ok(test.status.textContent.length > 0, 'Autofill failure must not silently clear the status');
        assert.equal(test.calls.length, 1); assert.equal(name.value, '');
    }
    for (const failure of failures()) {
        const test = base([failure]);
        const container = new Element(), list = new Element(), empty = new Element();
        test.input.dataset = {recipientsUrl: '/messages/recipients', searchFailed: 'Suggestions unavailable'};
        test.input.parentElement = new Element(); test.input.parentElement.selectors = {'.messages-recipient-results': container};
        container.selectors = {'[data-no-recipients]': empty};
        test.ids['messages-recipient'] = test.input; test.ids['messages-recipient-results'] = list; test.ids['messages-recipient-status'] = test.status;
        test.run(read('modules/messages/Assets/js/messages.js'));
        test.input.listeners.input(); await test.callbacks.shift()();
        assert.equal(test.status.textContent, 'Suggestions unavailable'); assert.equal(container.hidden, true);
        assert.equal(test.input.value, 'Fixture'); assert.equal(test.calls.length, 1);
    }
    // Account table must reject HTTP errors and unrecognizable HTML without injecting a PHP diagnostic page.
    for (const failure of [reply(500, 'PRIVATE DIAGNOSTIC', 'text/html'), reply(403, 'Forbidden', 'text/html'),
        reply(200, 'malformed', 'text/html'), ...failures()]) {
        const test = base([failure]);
        test.nodes['[data-admin-account-search]'] = test.form; test.nodes['[data-admin-account-table]'] = test.table;
        test.form.dataset.tableUrl = '/admin/accounts/table';
        test.window.DOMParser = class { parseFromString() { return {querySelector: () => null}; } };
        test.run(read('themes/admin/Assets/js/admin.js'));
        test.doc.listeners.DOMContentLoaded(); await flush();
        assert.equal(test.table.children[0]?.textContent, 'Table unavailable');
        assert.equal(test.table.children[0]?.attributes.role, 'alert');
        assert.equal(test.table.attributes['aria-busy'], 'false'); assert.equal(test.calls.length, 1);
    }
    for (const failure of failures()) {
        const test = base([failure]);
        test.body.dataset = {...test.body.dataset, mailQueueUrl: '/mail-queue/process', csrfName: 'csrf_test_name', csrfHash: 'fixture'};
        test.run(read('themes/admin/Assets/js/admin.js'));
        test.callbacks.shift()(); await flush();
        assert.equal(test.body.children[0]?.textContent, 'Mail queue unavailable');
        assert.equal(test.calls.length, 1, 'Background mail processing must not be replayed automatically');
    }
    for (const failure of failures()) {
        const test = base([failure]);
        test.window.jQuery = () => {};
        test.body.dataset = {...test.body.dataset, mailQueueUrl: '/mail-queue/process', csrfName: 'csrf_test_name', csrfHash: 'fixture', backgroundError: 'Background mail unavailable'};
        test.run(read('themes/default/Assets/js/main.js'));
        test.callbacks.shift()(); await flush();
        assert.equal(test.body.children[0]?.textContent, 'Background mail unavailable'); assert.equal(test.calls.length, 1);
    }
    for (const client of ['store', 'gm', 'poll', 'spotlight', 'update', 'preflight']) {
        for (const failure of failures()) {
            const test = base([failure]);
            const alerts = [];
            test.window.FusionGenAdmin = {alert: async (type, message) => alerts.push({type, message})};
            test.form.dataset = {...test.form.dataset, failed: 'Poll unavailable', requestFailed: 'Store unavailable', errorMessage: 'Update unavailable'};
            const root = new Element(); root.dataset = {error: 'GM unavailable', moveFailed: 'Move unavailable'};
            if (client === 'store') {
                test.run(read('modules/store/Assets/js/admin.js'));
                await test.doc.listeners.submit({target: test.form, submitter: test.form.button, preventDefault() {}});
            } else if (client === 'gm') {
                test.nodes['[data-gm-root]'] = root;
                test.run(read('modules/gm/Assets/js/admin.js'));
                await root.listeners.submit({target: test.form, submitter: test.form.button, preventDefault() {}});
            } else if (client === 'poll') {
                test.lists['[data-poll-admin-create]'] = [test.form];
                test.run(read('modules/sidebox_poll/Assets/js/admin.js'));
                await test.form.listeners.submit({submitter: test.form.button, preventDefault() {}});
            } else if (client === 'spotlight') {
                const row = new Element(); row.previousElementSibling = new Element();
                test.context.HTMLTableRowElement = Element;
                test.form.selectors['input[name="direction"]'] = {value: 'up'};
                test.form.closest = selector => selector === '[data-spotlight-row]' ? row : root;
                test.lists['[data-spotlight-move]'] = [test.form];
                test.run(read('modules/sidebox_spotlight/Assets/js/admin.js'));
                await test.form.listeners.submit({preventDefault() {}});
            } else {
                if (client === 'update') {
                    test.lists['[data-admin-update-widget]'] = [test.form];
                    test.form.closest = () => root;
                    root.selectors = {'[data-update-message]': test.status};
                } else {
                    test.lists['[data-admin-update-preflight]'] = [root];
                    root.dataset = {url: '/admin/updates/preflight', errorMessage: 'Preflight unavailable'};
                    test.nodes['[data-update-install-button]'] = test.form.button;
                }
                test.run(read('modules/admin/Assets/js/admin.js')); await flush();
            }
            assert.equal(test.calls.length, 1, `${client}: do not replay errors`);
            if (client === 'preflight') {
                assert.ok(root.children[0]?.textContent.length > 0);
                assert.equal(root.attributes['aria-busy'], 'false'); assert.equal(test.form.button.disabled, true);
            } else if (client === 'update') {
                assert.ok(test.status.textContent.length > 0); assert.equal(test.form.button.disabled, false);
            } else {
                assert.equal(alerts.length, 1, `${client}: show an error, not only a console exception`);
                assert.equal(alerts[0].type, 'error'); assert.ok(alerts[0].message.length > 0);
                assert.equal(test.form.button.disabled, false);
            }
        }
    }
    for (const client of ['unstuck', 'levelup', 'teleport']) {
        for (const failure of failures()) {
            const test = base([failure]);
            const root = new Element(); root.dataset = {error: 'Game action unavailable'};
            root.selectors = {[`.${client}-status`]: test.status};
            root.lists = {[`[data-${client}-form]`]: [test.form]};
            test.nodes[`[data-${client}-root]`] = root;
            test.window.confirm = () => true;
            if (client === 'teleport') {
                const panel = new Element(); panel.dataset = {};
                panel.lists = {'[data-teleport-form]': [test.form]};
                root.lists['[data-teleport-panel]'] = [panel];
                test.form.dataset = {realm: '1', faction: '0', requiredLevel: '1'};
                test.form.elements = {guid: new Input(), request_key: new Input()};
                test.form.selectors.button = test.form.button;
                test.input.dataset = {realm: '1', faction: '1', level: '80'};
            }
            test.run(read(`modules/${client}/Assets/js/${client}.js`));
            if (client === 'teleport') root.listeners.change({target: test.input});
            await root.listeners.submit({target: test.form, preventDefault() {}});
            assert.equal(test.calls.length, 1);
            assert.ok(test.status.textContent.length > 0);
            assert.equal(test.status.dataset.state, 'error'); assert.equal(test.form.button.disabled, false);
        }
    }
    console.log('Account AJAX failures passed: UCP settings/2FA/avatar, recipients and game tools; ACP forms, autofill, accounts, updates, store, GM, polls, spotlight and mail queue; HTTP 500/403, malformed JSON, network/body aborts, visible errors, loading reset and no replay.');
})().catch(error => { console.error(error); process.exitCode = 1; });
