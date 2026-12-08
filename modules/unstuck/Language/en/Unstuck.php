<?php

declare(strict_types=1);

$lang = [];
$lang['title'] = 'Character unstuck';
$lang['intro'] = 'Move an offline character safely to its home location.';
$lang['votePoints'] = 'VP';
$lang['characters'] = 'Your characters';
$lang['level'] = 'Level';
$lang['zone'] = 'Zone';
$lang['online'] = 'Online';
$lang['offline'] = 'Offline';
$lang['mustBeOffline'] = 'The character must be offline.';
$lang['takeMeHome'] = 'Take me home';
$lang['freeService'] = 'This service is free.';
$lang['serviceCost'] = 'Service cost';
$lang['confirm'] = 'Use unstuck';
$lang['confirmAction'] = 'Move this character to its home location?';
$lang['cancel'] = 'Cancel';
$lang['noCharacters'] = 'No characters are available.';
$lang['actionFailed'] = 'The unstuck request could not be completed.';
$lang['invalidRequest'] = 'The request expired or is invalid. Try again.';
$lang['realmMissing'] = 'The selected realm no longer exists.';
$lang['emulatorUnsupported'] = 'This realm emulator does not support the unstuck service.';
$lang['accountMissing'] = 'Your CMS account data could not be found.';
$lang['characterMissing'] = 'The selected character does not belong to your account.';
$lang['characterOnline'] = 'Log the character out before using unstuck.';
$lang['homeLocationMissing'] = 'The character has no valid home location for this realm emulator.';
$lang['cannotAfford'] = 'You do not have enough vote points.';
$lang['persistenceFailed'] = 'The character could not be moved safely. No points were charged.';
$lang['revivedAndMovedHome'] = '%s was revived and moved home.';
$lang['movedHome'] = '%s was moved home. Resurrection was not performed.';
$lang['configPriceVotePoints'] = 'Vote-point price';
$lang['configRequestTtl'] = 'Request validity in seconds';
$lang['configAttemptRevive'] = 'Attempt resurrection through the realm console';
$lang['configReviveCommand'] = 'Realm resurrection command';
$lang['configHomeOrientation'] = 'Home orientation';
$lang['manifestName'] = 'Character unstuck';
$lang['manifestDescription'] = 'Moves owned offline characters to emulator-specific home locations.';
$lang['permissionView'] = 'View the character unstuck page.';
$lang['permissionUse'] = 'Use the character unstuck service.';

return $lang;
