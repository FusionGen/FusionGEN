'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const root = path.join(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8').replace(/\r\n/g, '\n');
const script = read('themes/admin/Assets/js/admin.js');
const start = script.indexOf("(() => {\n    const endpoint = document.body?.dataset.mailQueueUrl");
assert.notEqual(start, -1, 'Mail queue client missing');
assert.match(read('modules/admin/Services/AdminShellContextBuilder.php'), /new Permission\('admin', 'manage_email'\)[\s\S]{0,80}#mail-queue/);
assert.match(read('modules/admin/Views/operations_index.tpl'), /id="mail-queue"/);
assert.match(read('themes/admin/Views/layout.tpl'), /data-mail-queue-admin-url/);

async function warning(queueUrl) {
    let inserted;
    let requests = 0;
    const body = {
        dataset: {
            mailQueueUrl: '/mail-queue/process', csrfName: 'csrf', csrfHash: 'fixture',
            mailQueueError: 'Queue warning', mailQueueAdminUrl: queueUrl, mailQueueLinkLabel: 'Mail queue',
        },
        prepend(node) { inserted = node; },
    };
    const context = {
        URL, URLSearchParams,
        document: {
            body,
            querySelector: () => null,
            createElement(tag) {
                return {
                    tag, children: [], attrs: {},
                    append(...children) { this.children.push(...children); },
                    setAttribute(name, value) { this.attrs[name] = value; },
                };
            },
        },
        window: {
            location: new URL('https://cms.example.test/admin'),
            setTimeout(run) { run(); },
            fetch() { requests++; return Promise.resolve({ok: false}); },
        },
    };
    vm.runInNewContext(script.slice(start), context);
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(requests, 1, 'Failed background request must not be replayed');
    assert.equal(inserted?.textContent, 'Queue warning');
    assert.equal(inserted?.attrs.role, 'alert');
    return inserted.children.find(child => child.tag === 'a');
}

(async () => {
    const link = await warning('/admin/email#mail-queue');
    assert.equal(link?.href, 'https://cms.example.test/admin/email#mail-queue');
    assert.equal(link?.textContent, 'Mail queue');
    assert.equal(await warning(''), undefined, 'No link without mail permission');
    assert.equal(await warning('https://foreign.example.test/admin/email'), undefined, 'No foreign links in ACP notices');
    console.log('Admin mail queue notice contract passed.');
})().catch(error => { console.error(error); process.exitCode = 1; });
