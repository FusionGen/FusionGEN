'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
class Element {
    dataset = {}; listeners = {}; textContent = '';
    addEventListener(event, callback) { this.listeners[event] = callback; }
    setAttribute(name, value) { this[name] = value; }
}
class Input extends Element {
    constructor(name, value) { super(); this.name = name; this.value = value; }
}
class Button extends Element { disabled = false; }
class Form extends Element {
    constructor(id, action) {
        super(); this.id = id; this.actionAttribute = action;
        this.action = new Input('action', 'clobbered');
        this.button = new Button(); this.error = new Element();
        this.token = new Input('csrf_test_name', 'stale');
        this.fields = {nickname: 'OriginalPlayer', password: 'FixtureOnly'};
        this.dataset = {csrfUrl: '/sub/index.php/captcha/csrf', unavailable: 'Unavailable'};
    }
    getAttribute(name) { return name === 'action' ? this.actionAttribute : null; }
    querySelector(selector) { return selector.includes('button') ? this.button : this.token; }
    querySelectorAll() { return [this.error]; }
    reportValidity() { return true; }
}
class Data extends URLSearchParams {
    constructor(form) { super({...form.fields, [form.token.name]: form.token.value}); }
}
const reply = (data, status = 200) => new Response(JSON.stringify(data), {status});
function client(server) {
    const forms = ['profile', 'password', 'delete'].map(name => new Form(
        name === 'delete' ? 'ucp-delete-account-form' : `ucp-${name}-form`,
        `http://localhost/sub/index.php/ucp/settings/${name}`,
    ));
    const exportToken = new Input('csrf_test_name', 'stale-export');
    const captcha = new Input('fusion_captcha_token', 'do-not-change');
    const outputs = {'ucp-global-status': new Element(), 'ucp-nickname-error': new Element()};
    const state = {confirmed: true, confirmations: 0, redirects: []};
    const window = {
        location: {href: 'http://localhost/sub/index.php/ucp/settings', origin: 'http://localhost', assign(url) { state.redirects.push(url); }},
        navigator: {}, confirm() { state.confirmations++; return state.confirmed; },
    };
    const context = vm.createContext({window,
        document: {body: {dataset: {}}, getElementById: id => outputs[id], querySelectorAll(selector) {
            return selector === 'input[type="hidden"]' ? [...forms.map(form => form.token), exportToken, captcha] : forms;
        }},
        HTMLFormElement: Form, HTMLInputElement: Input, HTMLButtonElement: Button, HTMLElement: Element,
        FormData: Data, URLSearchParams, URL, Headers, fetch: server,
    });
    for (const script of ['public/assets/fusiongen/js/form-request.js', 'modules/ucp/Assets/js/settings.js']) {
        vm.runInContext(fs.readFileSync(script, 'utf8'), context);
    }
    return {forms, exportToken, captcha, outputs, state,
        submit: form => form.listeners.submit({preventDefault() {}})};
}
(async () => {
    let token = 0, active = 0, maxActive = 0, mutations = 0;
    const urls = [];
    const c = client(async (url, options) => {
        urls.push(url);
        if (!options.method) return reply({csrfName: 'csrf_test_name', csrfHash: String(token)});
        active++; maxActive = Math.max(maxActive, active);
        await new Promise(resolve => setTimeout(resolve, 3));
        assert.equal(options.body.get('csrf_test_name'), String(token));
        assert.equal(options.body.get('nickname'), 'OriginalPlayer');
        active--; mutations++;
        return reply({csrfHash: String(++token), errors: {nickname: 'Validation fixture'}}, 422);
    });
    await c.submit(c.forms[0]);
    assert.ok(c.forms.every(form => form.token.value === '1'));
    assert.equal(c.exportToken.value, '1');
    token++; // A different tab rotates the session; preflight must refresh before the next POST.
    await c.submit(c.forms[1]);
    assert.ok(c.forms.every(form => form.token.value === '3'));
    assert.equal(c.captcha.value, 'do-not-change');
    assert.equal(c.outputs['ucp-nickname-error'].textContent, 'Validation fixture');
    await Promise.all([c.submit(c.forms[0]), c.submit(c.forms[0]), c.submit(c.forms[1])]);
    assert.equal(mutations, 4, 'double submit must not duplicate mutations');
    assert.equal(maxActive, 1, 'different UCP forms must share the request queue');
    assert.ok(urls.every(url => !url.includes('HTMLInputElement')));
    assert.equal(urls[0], 'http://localhost/sub/index.php/captcha/csrf');
    assert.equal(c.forms[0].fields.password, 'FixtureOnly');

    let posts = 0, executed = 0;
    const retry = client(async (url, options) => {
        if (!options.method) return reply({csrfName: 'csrf_test_name', csrfHash: 'old'});
        posts++;
        if (posts === 1) return reply({error: 'csrf_expired', csrfName: 'csrf_test_name', csrfHash: 'fresh'}, 403);
        assert.equal(options.body.get('csrf_test_name'), 'fresh'); executed++;
        return reply({csrfHash: 'after', redirect: '/ucp'});
    });
    await retry.submit(retry.forms[1]);
    assert.equal(posts, 2); assert.equal(executed, 1); assert.deepEqual(retry.state.redirects, ['/ucp']);

    for (const status of [401, 403, 422, 429, 500, 'network', 'repeated-csrf']) {
        let count = 0;
        const rejected = client(async (url, options) => {
            if (!options.method) return reply({csrfName: 'csrf_test_name', csrfHash: 'fresh'});
            count++;
            if (status === 'network') throw new Error('offline');
            return status === 'repeated-csrf'
                ? reply({error: 'csrf_expired', csrfName: 'csrf_test_name', csrfHash: 'again'}, 403)
                : reply({error: 'rejected'}, status);
        });
        await rejected.submit(rejected.forms[1]);
        assert.equal(count, status === 'repeated-csrf' ? 2 : 1, 'must not replay an executed/uncertain mutation');
        assert.equal(rejected.forms[1].button.disabled, false);
    }
    let deleted = 0;
    const removal = client(async (url, options) => {
        if (!options.method) return reply({csrfName: 'csrf_test_name', csrfHash: 'fresh'});
        deleted++; return reply({redirect: '/login', csrfHash: 'after'});
    });
    removal.state.confirmed = false;
    await removal.submit(removal.forms[2]);
    assert.equal(deleted, 0);
    removal.state.confirmed = true;
    await removal.submit(removal.forms[2]);
    assert.equal(deleted, 1); assert.equal(removal.state.confirmations, 2);
    console.log('UCP client CSRF contract passed: sibling/export tokens, cross-tab rotation, queue, double-submit guard, confirmation and bounded pre-controller retry.');
})().catch(error => { console.error(error); process.exitCode = 1; });
