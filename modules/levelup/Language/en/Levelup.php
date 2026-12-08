<?php

declare(strict_types=1);

$lang = [];
$lang['title'] = 'Character level up';
$lang['intro'] = 'Purchase a configured target level for one of your offline characters.';
$lang['donationPoints'] = 'DP';
$lang['characters'] = 'Your characters';
$lang['level'] = 'Level';
$lang['zone'] = 'Zone';
$lang['targetLevel'] = 'Target level';
$lang['price'] = 'Price';
$lang['online'] = 'Online';
$lang['offline'] = 'Offline';
$lang['mustBeOffline'] = 'The character must be offline.';
$lang['maximumReached'] = 'No higher level package is available for this character.';
$lang['purchase'] = 'Purchase level';
$lang['confirm'] = 'Confirm purchase';
$lang['confirmAction'] = 'Purchase the selected level package? This cannot be reverted.';
$lang['cancel'] = 'Cancel';
$lang['noCharacters'] = 'No characters are available.';
$lang['actionFailed'] = 'The level purchase could not be completed.';
$lang['invalidRequest'] = 'The request expired or is invalid. Try again.';
$lang['busy'] = 'Another level purchase for this character is already running.';
$lang['realmMissing'] = 'The selected realm no longer exists.';
$lang['emulatorUnsupported'] = 'This realm emulator does not support character leveling.';
$lang['accountMissing'] = 'Your CMS account data could not be found.';
$lang['characterMissing'] = 'The selected character does not belong to your account.';
$lang['characterOnline'] = 'Log the character out before purchasing a level.';
$lang['invalidPlan'] = 'The selected level package is not available for this realm.';
$lang['levelAlreadyReached'] = 'The character has already reached this level.';
$lang['cannotAfford'] = 'You do not have enough donation points.';
$lang['consoleUnavailable'] = 'The realm console could not apply the level. Your points were refunded.';
$lang['commandNotApplied'] = 'The realm did not apply the new level. Your points were refunded.';
$lang['persistenceFailed'] = 'The level purchase could not be saved safely. Check your point balance before retrying.';
$lang['completed'] = '%s was raised to level %s.';
$lang['configLevelPrices'] = 'Level prices as level:DP pairs';
$lang['configExpansionLevelCaps'] = 'Expansion caps as expansion:level pairs';
$lang['configRequestTtl'] = 'Request validity in seconds';
$lang['configLockWait'] = 'Concurrent purchase lock wait in seconds';
$lang['manifestName'] = 'Character level up';
$lang['manifestDescription'] = 'Securely purchases emulator-aware character level upgrades with donation points.';
$lang['permissionView'] = 'View the character level-up page.';
$lang['permissionUse'] = 'Purchase character level upgrades.';

return $lang;
