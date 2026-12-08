<?php

declare(strict_types=1);

// Map proper names use the canonical client names until a verified Romanian
// Map DBC export is available. All surrounding interface text is translated.
$english = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'en' . DIRECTORY_SEPARATOR . 'WowMaps.php';

$lang = [];
$lang['maps'] = $english['maps'];

return $lang;
