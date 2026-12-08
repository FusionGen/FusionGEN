'use strict';

(() => {
    const source = document.querySelector('meta[name="csp-style-nonce"][nonce]');
    const nonce = source instanceof HTMLMetaElement ? source.nonce : '';
    if (nonce === '') {
        return;
    }

    const createElement = Document.prototype.createElement;
    Document.prototype.createElement = function (name, options) {
        const element = createElement.call(this, name, options);
        if (String(name).toLowerCase() === 'style' && element instanceof HTMLStyleElement) {
            element.nonce = nonce;
        }

        return element;
    };
})();
