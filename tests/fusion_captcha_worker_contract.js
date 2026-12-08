'use strict';

const crypto = require('node:crypto');

let handler = null;
let result = null;
global.self = {
    addEventListener(type, callback) {
        if (type === 'message') {
            handler = callback;
        }
    },
    postMessage(message) {
        if (typeof message.nonce === 'string' || typeof message.error === 'string') {
            result = message;
        }
    },
};

require('../public/assets/fusiongen/js/fusion-captcha-worker.js');
if (typeof handler !== 'function') {
    throw new Error('FusionCaptcha worker did not register its message handler.');
}

const challenge = {
    id: 'test-challenge',
    action: 'login',
    salt: 'test-salt',
    difficulty: 12,
};
handler({data: challenge});
if (!result || typeof result.nonce !== 'string') {
    throw new Error('FusionCaptcha worker did not solve a valid challenge.');
}

const digest = crypto
    .createHash('sha256')
    .update(`${challenge.id}:${challenge.action}:${challenge.salt}:${result.nonce}`)
    .digest();
if (digest[0] !== 0 || (digest[1] >>> 4) !== 0) {
    throw new Error('FusionCaptcha worker returned an invalid proof of work.');
}

console.log('FusionCaptcha worker contract passed.');
