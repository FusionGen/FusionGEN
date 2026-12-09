'use strict';

// Repository hygiene guard, not a substitute for credential rotation or a full secret audit.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {execFileSync} = require('node:child_process');
const root = path.resolve(__dirname, '..');
const files = execFileSync('git', ['ls-files', '-z'], {cwd: root, encoding: 'utf8'})
    .split('\0').filter(Boolean);
const privateFiles = new Set([
    '.env', 'app/Config/connections.php', 'app/Config/owner-config.php',
    'app/Config/connections.key.php', 'app/Config/connections.key.php.lock',
    'app/Config/fusion.php', 'app/Config/mail.php',
]);
const rules = [
    ['private signing key', /-----BEGIN (?:RSA |EC |OPENSSH |ENCRYPTED )?PRIVATE KEY-----/],
    ['personal Windows profile path', /[A-Z]:[\\/]+Users[\\/]+(?!<|\{|YOUR_|example(?:[\\/]|$)|Public[\\/]|Default[\\/])[^\s"'<>\\/]+[\\/]/i],
    ['live payment credential', /\b(?:sk_live_|rk_live_|whsec_)[A-Za-z0-9]{24,}\b/],
    ['personal Discord contact in support policy', /\b[A-Za-z0-9_.-]+#\d{4}\b|https?:\/\/(?:discord\.gg|discord(?:app)?\.com\/invite)\/[^\s)]+/],
];
const failures = [];
for (const file of files) {
    if (privateFiles.has(file)) failures.push(file + ': runtime configuration must not be tracked');
    const absolute = path.join(root, file);
    if (!fs.existsSync(absolute) || !fs.statSync(absolute).isFile()) continue;
    const content = fs.readFileSync(absolute).toString('utf8');
    for (const [label, pattern] of rules) {
        if (label.includes('support policy') && !file.startsWith('.github/')) continue;
        if (pattern.test(content)) failures.push(file + ': ' + label);
    }
    if (/^\.github\/(?:SECURITY|CODE_OF_CONDUCT)\.md$/.test(file)
        && /\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/i.test(content)) {
        failures.push(file + ': use maintainer contact options instead of a personal email');
    }
}
const fixture = path.join(root, 'tests/fixtures/v2_cms_schema.sql');
if (fs.existsSync(fixture)) {
    const schema = fs.readFileSync(fixture, 'utf8');
    assert.ok(!/^\s*(?:INSERT|REPLACE|LOAD\s+DATA)\b/im.test(schema), 'The distributed v2 fixture must contain schema only');
}
assert.deepEqual(failures, [], 'Potential personal data or secrets (values intentionally omitted)');
console.log('Repository privacy contract passed: ' + files.length + ' tracked files; runtime configuration, contact policies, key patterns and schema-only fixture checked.');
