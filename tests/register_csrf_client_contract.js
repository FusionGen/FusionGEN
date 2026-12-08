'use strict';
// Run the actual registration client and request coordinator against a rotating-session fixture.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
class Element {
    dataset = {}; listeners = {}; textContent = '';
    addEventListener(event, handler) { this.listeners[event] = handler; }
    setAttribute() {}
}
class Input extends Element {
    constructor(name, value) { super(); this.name = name; this.value = value; }
    checkValidity() { return true; }
}
class Button extends Element {}
class Image extends Element {}
class Form extends Element {
    action = 'http://localhost/register';
    getAttribute(name) { return name === 'action' ? 'http://localhost/register' : null; }
    reportValidity() { return true; }
    querySelector(selector) { return selector.includes('button') ? button : null; }
}
const form = new Form(), button = new Button();
const csrf = new Input('csrf_test_name', 'old');
const email = new Input('email', 'test@example.invalid');
const username = new Input('username', 'testuser');
const elements = {
    'register-form': form, 'register-email': email, 'register-username': username,
    'register-email-status': new Element(), 'register-username-status': new Element(),
    'register-registration-status': new Element(),
};
form.dataset = {emailCheckUrl: '/register/check/email', usernameCheckUrl: '/register/check/username'};
class Data extends URLSearchParams {
    constructor(value) { super(value instanceof Form ? {email: email.value, username: username.value} : value); }
}
let token = 0, calls = [], redirects = 0;
const context = vm.createContext({
    window: {location: {href: form.action, origin: 'http://localhost', assign() { redirects++; }}, navigator: {}},
    document: {getElementById: id => elements[id], querySelectorAll: () => [csrf], body: {dataset: {}}},
    HTMLFormElement: Form, HTMLInputElement: Input, HTMLImageElement: Image,
    HTMLButtonElement: Button, HTMLElement: Element, FormData: Data, URLSearchParams, URL, Headers,
    async fetch(url, options) {
        if (!options.method) return new Response(JSON.stringify({csrfName: csrf.name, csrfHash: String(token)}));
        await new Promise(resolve => setTimeout(resolve, 3));
        assert.equal(options.body.get(csrf.name), String(token));
        calls.push(url);
        return new Response(JSON.stringify({available: true, redirect: url.endsWith('/register') ? '/ucp' : undefined, csrfHash: String(++token)}));
    },
});
vm.runInContext(fs.readFileSync('public/assets/fusiongen/js/form-request.js', 'utf8'), context);
vm.runInContext(fs.readFileSync('modules/register/Assets/js/register-captcha.js', 'utf8'), context);
(async () => {
    const event = {preventDefault() {}};
    const check = email.listeners.change();
    const submit = form.listeners.submit(event);
    await form.listeners.submit(event); // double submit must not produce a second account request
    await Promise.all([check, submit]);
    assert.deepEqual(calls, ['http://localhost/register/check/email', 'http://localhost/register']);
    assert.equal(redirects, 1); assert.equal(button.disabled, false);
    assert.equal(elements['register-email-status'].dataset.valid, 'true');
    console.log('Registration client contract passed: concurrent availability/submit, current CSRF, double-submit guard.');
})().catch(error => { console.error(error); process.exitCode = 1; });
