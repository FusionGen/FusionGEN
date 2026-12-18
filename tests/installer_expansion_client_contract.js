'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

class Element {
    constructor() { this.dataset = {}; this.textContent = ''; }
}
class Select extends Element {
    constructor() {
        super();
        this.options = ['', ...Array.from({length: 12}, (_, id) => String(id))].map(value => ({value}));
        this.value = '';
    }
    dispatchEvent(event) { assert.equal(event.type, 'change'); }
}

const selected = new Select();
const status = new Element();
const reader = new Element();
reader.dataset = {readSuccess: 'Read', readError: 'Choose manually'};
reader.querySelector = () => status;
const document = {
    addEventListener() {},
    querySelector: () => selected,
    querySelectorAll: () => [],
};
let networkCalls = 0;
const script = fs.readFileSync(path.join(__dirname, '../public/assets/installer/installer.js'), 'utf8');
const sandbox = {
    document, window: {addEventListener() {}}, HTMLElement: Element, HTMLSelectElement: Select, Event,
    fetch: () => { ++networkCalls; throw new Error('Legacy config must not be sent over the network'); },
};
vm.runInNewContext(script.replace(/\}\)\(\);\s*$/, 'globalThis.readLegacyExpansion = readLegacyExpansion; globalThis.parser = legacyAccountExpansion; })();'), sandbox);

(async () => {
    const read = async (php, size = php.length) => {
        const input = {
            value: 'C:\\private\\fusion.php', isConnected: true, closest: () => reader,
            files: [{size, text: async () => php}],
        };
        await sandbox.readLegacyExpansion(input);
        assert.equal(input.value, '', 'Do not retain a selected private config file');
    };
    await read("<?php\n/* $config['max_expansion'] = 1; */\n$config['fixture_private'] = 'fixture-secret';\n$config['max_expansion'] = '4';");
    assert.equal(selected.value, '4');
    assert.equal(status.textContent, 'Read');
    await read('<?php $config["max_expansion"] = 0;');
    assert.equal(selected.value, '0', 'Classic is an explicit valid option');
    await read("<?php $config['max_expansion'] = 11;");
    assert.equal(selected.value, '11');
    for (const invalid of [
        "// $config['max_expansion'] = 4;",
        "$config['max_expansion'] = 12;",
        "$config['max_expansion'] = -1;",
        "$config['max_expansion'] = 4 + 0;",
        "$config['max_expansion'] = 4; $config['max_expansion'] = 2;",
        "$config['note'] = '$config[\"max_expansion\"] = 4;';",
        '<?php return ["another_option" => 4];',
    ]) {
        assert.equal(sandbox.parser(invalid), null);
        await read(invalid);
        assert.equal(selected.value, '11', 'Invalid files must not replace the previous selection');
        assert.equal(status.textContent, 'Choose manually');
    }
    await read("$config['max_expansion'] = 4;", 256 * 1024 + 1);
    assert.equal(status.textContent, 'Choose manually');
    assert.equal(networkCalls, 0);
    assert.ok(!status.textContent.includes('fixture-secret'));
    console.log('Installer expansion import passed: local-only prefill, range, conflicting values and manual fallback.');
})().catch(error => { console.error(error); process.exitCode = 1; });
