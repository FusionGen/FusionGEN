'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
class Element {
    constructor(providers = '', inputs = []) { this.dataset = {captchaProviders: providers}; this.inputs = inputs; this.hidden = false; }
    querySelectorAll() { return this.inputs; }
}
class FieldSet extends Element {}
class Select extends Element {
    value = 'fusion_captcha';
    listeners = {};
    addEventListener(event, callback) { this.listeners[event] = callback; }
}
const input = value => ({value, disabled: false});
const provider = new Select(), theme = input('dark'), score = input('60');
const recaptchaKey = input('saved-google-key'), turnstileKey = input('saved-cloudflare-key'), difficulty = input('16');
const blocks = [new Element('fusion_captcha recaptcha_v2 turnstile', [theme]),
    new FieldSet('recaptcha_v2 recaptcha_v3', [recaptchaKey, score]),
    new Element('recaptcha_v3', [score]), new FieldSet('turnstile', [turnstileKey]), new FieldSet('fusion_captcha', [difficulty])];
const source = fs.readFileSync(path.join(__dirname, '../modules/admin/Assets/js/admin.js'), 'utf8');
vm.runInNewContext(source.slice(0, source.indexOf('    const chartColor')) + '\n})();', {
    document: {querySelector: () => provider, querySelectorAll: () => blocks},
    HTMLSelectElement: Select, HTMLFieldSetElement: FieldSet,
});
for (const value of ['fusion_captcha', 'inbuilt', 'recaptcha_v2', 'recaptcha_v3', 'turnstile', 'fusion_captcha']) {
    provider.value = value; provider.listeners.change();
    for (const block of blocks) {
        const visible = block.dataset.captchaProviders.split(' ').includes(value);
        assert.equal(block.hidden, !visible, value + ': hidden state');
        if (block instanceof FieldSet) assert.equal(block.disabled, !visible, value + ': disabled fieldset');
    }
    assert.equal(score.disabled, value !== 'recaptcha_v3');
    assert.equal(recaptchaKey.disabled, !value.startsWith('recaptcha_'));
    assert.equal(turnstileKey.disabled, value !== 'turnstile');
    assert.equal(difficulty.disabled, value !== 'fusion_captcha');
    assert.equal(theme.disabled, !['fusion_captcha', 'recaptcha_v2', 'turnstile'].includes(value));
    assert.equal(recaptchaKey.value, 'saved-google-key'); assert.equal(turnstileKey.value, 'saved-cloudflare-key');
}
console.log('ACP CAPTCHA settings passed: five providers, v3-only score, disabled hidden inputs and preserved values.');
