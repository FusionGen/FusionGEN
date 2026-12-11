'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const source = fs.readFileSync(path.join(__dirname, '../modules/admin/Assets/js/admin.js'), 'utf8');
const script = source.slice(source.indexOf('    // SMTP test mail:'), source.indexOf("    document.querySelectorAll('[data-admin-update-preflight]')"));
class Element { closest() { return this; } }
class Button extends Element {
    disabled = false;
    dataset = {url: '/admin/settings/mail/test', tokenUrl: '/admin/settings/mail/test/token', recipient: 'admin@example.test',
        invalid: 'Invalid address', failed: 'Failed', uncertain: 'Delivery uncertain'};
}
const token = {ok: true, json: async () => ({status: 'success', csrfName: 'csrf_test', csrfHash: 'fresh'})};
const response = (ok, payload) => ({ok, json: async () => payload});
(async () => {
    for (const kind of ['success', 'failure', '403', '500', 'json', 'shape', 'network', 'abort', 'preflight', 'cancel']) {
        const button = new Button(); const calls = []; let listener; let options; let validation = ''; let success = '';
        const window = {location: {href: 'http://localhost/admin/settings', origin: 'http://localhost'},
            setTimeout: () => 1, clearTimeout() {},
            FusionGenAdmin: {updateCsrf() {}, alert: async (_, text) => { success = text; }},
            fetch: async (url, opts) => {
                calls.push({url, opts});
                if (opts.method !== 'POST') { if (kind === 'preflight') throw new TypeError(); return token; }
                if (kind === 'network') throw new TypeError();
                if (kind === 'abort') throw new DOMException('Aborted', 'AbortError');
                if (kind === 'json') return {ok: false, json: async () => { throw new SyntaxError(); }};
                if (kind === 'shape') return response(true, {message: 'not success'});
                return response(kind === 'success', kind === 'success' ? {ok: true, message: 'Accepted'} : {ok: false, message: 'Rejected'});
            },
        };
        window.Swal = {isLoading: () => false, showValidationMessage: text => { validation = text; }, fire: async input => {
            options = input;
            assert.equal(button.disabled, true);
            assert.equal(input.inputValue, 'admin@example.test');
            assert.equal(input.inputValidator('broken'), 'Invalid address');
            if (kind === 'cancel') return {isConfirmed: false};
            const value = await input.preConfirm(' test@example.test ');
            return {isConfirmed: value !== false, value};
        }};
        vm.runInNewContext(script, {window, document: {addEventListener: (_, fn) => { listener = fn; }},
            Element, HTMLButtonElement: Button, URL, URLSearchParams, AbortController});
        await listener({target: button, preventDefault() {}});
        assert.equal(button.disabled, false);
        assert.equal(calls.filter(call => call.opts.method === 'POST').length, ['cancel', 'preflight'].includes(kind) ? 0 : 1, 'No automatic send replay');
        if (kind === 'success') {
            assert.equal(success, 'Accepted');
            assert.equal(calls[1].opts.body.get('email'), 'test@example.test');
            assert.equal(calls[1].opts.body.get('csrf_test'), 'fresh');
        } else if (kind !== 'cancel') assert.ok(validation.length > 0, 'Failure must be visible');
        assert.equal(options.showLoaderOnConfirm, true);
    }
    console.log('ACP test mail client passed: editable prefill, validation, cancel, fresh CSRF, success, 500/403, broken JSON, network/abort, loading reset and no replay.');
})().catch(error => { console.error(error); process.exitCode = 1; });
