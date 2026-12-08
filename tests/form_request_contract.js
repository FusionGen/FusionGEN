'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const normalized = source => source.replace(/\r\n/g, '\n').trimEnd();
const source = fs.readFileSync('public/assets/fusiongen/js/form-request.js', 'utf8');
for (const module of ['auth', 'register', 'ucp']) {
    assert.equal(normalized(fs.readFileSync(`modules/${module}/Assets/js/form-request.js`, 'utf8')), normalized(source));
}
class Input { constructor(name, value) { this.name = name; this.value = value; } }
class Form {
    constructor(action) { this.action = action; this.actionAttribute = action; this.dataset = {}; }
    getAttribute(name) { return name === 'action' ? this.actionAttribute : null; }
}
class Data extends URLSearchParams {}
const response = (body, status = 200) => new Response(JSON.stringify(body), {status});
function client(server, action = 'http://localhost/sub/index.php/register', locks) {
    const csrf = new Input('csrf_test_name', 'stale');
    const captcha = new Input('fusion_captcha_token', 'captcha-not-csrf');
    const body = {dataset: {}};
    const window = {location: new URL(action), navigator: {locks}};
    vm.runInNewContext(source, {
        window, document: {body, querySelectorAll: () => [csrf, captcha]},
        URL, URLSearchParams, FormData: Data, Headers, HTMLFormElement: Form,
        HTMLInputElement: Input, fetch: server,
    });
    return {api: window.FusionFormRequest, form: new Form(action), csrf, captcha, body};
}
(async () => {
    let token = 0, active = 0, maxActive = 0, mutations = 0;
    const calls = [];
    const server = async (url, options) => {
        calls.push(url);
        if (!options.method) return response({csrfName: 'csrf_test_name', csrfHash: String(token)});
        active++; maxActive = Math.max(maxActive, active);
        const received = options.body.get('csrf_test_name');
        await new Promise(resolve => setTimeout(resolve, 3));
        active--;
        assert.equal(received, String(token), 'queued requests must use a fresh token');
        mutations++;
        return response({csrfHash: String(++token)});
    };
    const c = client(server);
    await Promise.all(['/register/check/email', '/register', '/captcha/fusion/challenge'].map(url =>
        c.api.fetch(c.form, url, {body: () => new Data({email: 'test@example.invalid'})})));
    assert.equal(mutations, 3); assert.equal(maxActive, 1);
    assert.equal(c.csrf.value, '3'); assert.equal(c.captcha.value, 'captcha-not-csrf');
    assert.equal(c.body.dataset.csrfHash, '3');
    assert.ok(calls[0].endsWith('/sub/index.php/captcha/csrf'));

    const nestedCalls = [];
    const nested = client(async (url, options) => {
        nestedCalls.push(url);
        return response(options.method ? {success: true} : {csrfName: 'csrf_test_name', csrfHash: 'nested'});
    }, 'http://localhost/sub/index.php/ucp/settings/profile');
    nested.form.action = new Input('action', 'save');
    nested.form.dataset.csrfUrl = '/sub/index.php/captcha/csrf';
    await nested.api.fetch(nested.form, '/sub/index.php/ucp/settings/profile', {body: () => new Data()});
    assert.equal(nestedCalls[0], 'http://localhost/sub/index.php/captcha/csrf');
    assert.equal(nestedCalls[1], 'http://localhost/sub/index.php/ucp/settings/profile');

    // Uncooperative tab rotates after preflight: only an explicit pre-controller rejection may retry.
    let posts = 0, executed = 0, builds = 0;
    const retry = client(async (url, options) => {
        if (!options.method) return response({csrfName: 'csrf_test_name', csrfHash: 'old'});
        posts++;
        assert.equal(options.body.get('email'), 'original');
        if (posts === 1) return response({error: 'csrf_expired', csrfName: 'csrf_test_name', csrfHash: 'new'}, 403);
        assert.equal(options.body.get('csrf_test_name'), 'new');
        executed++;
        return response({csrfHash: 'after'});
    });
    await retry.api.fetch(retry.form, '/register', {body: () => { builds++; return new Data({email: 'original'}); }});
    assert.equal(posts, 2); assert.equal(executed, 1); assert.equal(builds, 1);

    for (const status of [401, 403, 422, 429, 500, 'network', 'repeated-csrf']) {
        let count = 0;
        const c = client(async (url, options) => {
            if (!options.method) return response({csrfName: 'csrf_test_name', csrfHash: 'fresh'});
            count++;
            if (status === 'network') throw new Error('offline');
            return status === 'repeated-csrf'
                ? response({error: 'csrf_expired', csrfName: 'csrf_test_name', csrfHash: 'fresh'}, 403)
                : response({error: 'validation'}, status);
        });
        try { await c.api.fetch(c.form, '/register', {body: () => new Data()}); } catch (e) {
            assert.equal(status, 'network');
        }
        assert.equal(count, status === 'repeated-csrf' ? 2 : 1);
    }
    assert.throws(() => c.api.fetch(c.form, 'https://foreign.invalid/login'), /cross_origin/);
    // A failed queue task must not strand later requests.
    await assert.rejects(c.api.fetch(c.form, '/login', {body: () => 'invalid'}), /invalid_form_body/);
    await c.api.fetch(c.form, '/login', {body: () => new Data()});

    // Web Locks coordinate separate browser contexts sharing a session.
    let lockTail = Promise.resolve(), lockCalls = 0;
    const locks = {request(name, task) {
        assert.ok(name.startsWith('fusiongen-csrf:')); lockCalls++;
        const result = lockTail.then(task); lockTail = result.catch(() => {}); return result;
    }};
    const a = client(server, 'http://localhost/login', locks);
    const b = client(server, 'http://localhost/register', locks);
    await Promise.all([a, b].map(c => c.api.fetch(c.form, '/login', {body: () => new Data()})));
    assert.equal(lockCalls, 2); assert.equal(maxActive, 1);
    console.log('Form request contract passed: queue, renewal, bounded safe retry, cross-tab lock, no mutation replay.');
})().catch(error => { console.error(error); process.exitCode = 1; });
