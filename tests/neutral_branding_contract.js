'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {execFileSync} = require('node:child_process');
const root = path.resolve(__dirname, '..');
const read = (relative) => fs.readFileSync(path.join(root, relative), 'utf8');
const tracked = execFileSync('git', ['ls-files', '-z', '--', 'app', 'modules', 'themes', 'tests'], {cwd: root, encoding: 'utf8'}).split('\0').filter(Boolean);
const branded = /project[-_ .]?reforged/i;
for (const relative of tracked) {
    if (!/\.(php|tpl|css|js|json|md|txt|svg)$/i.test(relative)
        || relative.includes('/vendor/') || !fs.existsSync(path.join(root, relative))) continue;
    assert.ok(!branded.test(read(relative)), 'Project-specific branding remains: ' + relative);
}
assert.ok(!/reforged/i.test(read('app/FusionGen/Themes/ThemePageRenderer.php')), 'Shared renderer must use generic asset names');
const discordConfig = read('modules/sidebox_discord/Config/Discord.php');
for (const key of ['server_id', 'invite_link']) {
    assert.ok(discordConfig.includes("'" + key + "' => ''"), 'Distributed community identifiers must be empty: ' + key);
}
const collectionReader = 'modules/character/Infrastructure/CharacterTabReader.php';
if (fs.existsSync(path.join(root, collectionReader))) {
    const readerSource = read(collectionReader);
    assert.ok(readerSource.includes("'image' => $icon,") && !readerSource.includes('creature-display-'), 'Collections must use normal icons, not a private image service');
}
const trackerStyle = 'modules/bugtracker/Assets/css/bugtracker.css';
if (fs.existsSync(path.join(root, trackerStyle))) {
    assert.ok(!/reforged/i.test(read(trackerStyle)), 'Native module CSS must not know a theme namespace');
}
for (const [directory, logo] of [
    ['themes/valindor', 'Assets/images/logo.svg'],
]) {
    if (!fs.existsSync(path.join(root, directory))) continue;
    const svg = read(directory + '/' + logo);
    assert.ok(svg.includes('<svg') && svg.includes('<title id="title">FusionGEN</title>'));
    assert.ok(!/<script|<foreignObject|https?:\/\//i.test(svg.replace('http://www.w3.org/2000/svg', '')), 'Wordmark must remain local and passive');
}
for (const retired of [
    'themes/valindor/Assets/images/logo-original-tight.png',
]) assert.ok(!fs.existsSync(path.join(root, retired)), 'Branded raster asset must not be distributed: ' + retired);
console.log('Neutral branding contract passed (tracked sources, shared code and passive local wordmarks).');
