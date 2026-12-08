<?php

// World of Warcraft zone names remain the canonical client names when no
// verified German dataset is available. UI text itself is translated.
$english = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'en' . DIRECTORY_SEPARATOR . 'WowZones.php';

$lang = [];
$lang['zones'] = $english['zones'];

return $lang;
