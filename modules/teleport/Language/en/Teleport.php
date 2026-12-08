<?php

$lang = [];
$lang['title'] = 'Character teleport';
$lang['intro'] = 'Choose an offline character and an available destination.';
$lang['characters'] = 'Characters';
$lang['locations'] = 'Destinations';
$lang['selectCharacter'] = 'Select a character first.';
$lang['selected'] = 'Selected';
$lang['level'] = 'Level';
$lang['zone'] = 'Zone';
$lang['gold'] = 'Gold';
$lang['vp'] = 'VP';
$lang['dp'] = 'DP';
$lang['free'] = 'Free';
$lang['teleport'] = 'Teleport';
$lang['noCharacters'] = 'No characters are available.';
$lang['noLocations'] = 'No destinations are available for this selection.';
$lang['balance'] = 'Balance';
$lang['actionFailed'] = 'The teleport could not be completed.';
$lang['teleported'] = '%s was teleported to %s.';
$lang['invalidRequest'] = 'This request is invalid or has already been used. Try again.';
$lang['accountMissing'] = 'Your website account data could not be found.';
$lang['cantAfford'] = 'You cannot afford this teleport.';
$lang['characterMissing'] = 'The selected character does not belong to your account.';
$lang['mustBeOffline'] = 'The selected character must be offline.';
$lang['levelTooLow'] = 'This destination requires a higher character level.';
$lang['emulatorUnsupported'] = 'This realm emulator does not support character teleportation.';
$lang['wrongFaction'] = 'This destination is not available to your faction.';
$lang['locationMissing'] = 'The selected destination is unavailable.';
$lang['persistenceFailed'] = 'The teleport could not be saved safely. Nothing was charged.';
$lang['adminSection'] = 'Teleport';
$lang['adminLink'] = 'Destinations';
$lang['adminTitle'] = 'Teleport destinations';
$lang['newLocation'] = 'New destination';
$lang['editLocation'] = 'Edit destination';
$lang['name'] = 'Name';
$lang['description'] = 'Description';
$lang['section'] = 'Section';
$lang['sectionHelp'] = 'Locations with the same translated section are grouped into one tab.';
$lang['generalSection'] = 'General';
$lang['realm'] = 'Realm';
$lang['coordinates'] = 'World coordinates';
$lang['x'] = 'X';
$lang['y'] = 'Y';
$lang['z'] = 'Z';
$lang['orientation'] = 'Orientation';
$lang['map'] = 'Map';
$lang['mapId'] = 'Map ID';
$lang['mapPreset'] = 'Known map';
$lang['customMap'] = 'Custom map ID';
$lang['mapHelp'] = 'The list shows common maps available for the selected realm expansion. You can still enter any emulator-specific map ID.';
$lang['priceType'] = 'Currency';
$lang['price'] = 'Price';
$lang['priceHelp'] = 'Free destinations must use a price of 0.';
$lang['faction'] = 'Faction';
$lang['requiredLevel'] = 'Required level';
$lang['requiredLevelHelp'] = 'Use 0 to allow characters of every level.';
$lang['anyFaction'] = 'Both factions';
$lang['alliance'] = 'Alliance';
$lang['horde'] = 'Horde';
$lang['actions'] = 'Actions';
$lang['edit'] = 'Edit';
$lang['delete'] = 'Delete';
$lang['confirmDelete'] = 'Do you really want to delete this destination?';
$lang['save'] = 'Save destination';
$lang['back'] = 'Back to destinations';
$lang['noRealms'] = 'Configure a realm before creating a destination.';
$lang['invalidRealm'] = 'Select an existing realm.';
$lang['invalidCoordinate'] = 'Enter a finite world coordinate within the allowed range.';
$lang['invalidPrice'] = 'The price exceeds the configured limit or does not match the currency.';
$lang['invalidDeletion'] = 'The deletion confirmation is invalid.';
$lang['locationCreated'] = 'The destination was created.';
$lang['locationUpdated'] = 'The destination was updated.';
$lang['locationDeleted'] = 'The destination was deleted.';
$lang['locationSaveFailed'] = 'The destination could not be saved.';
$lang['locationDeleteFailed'] = 'The destination could not be deleted.';
$lang['configMaxVpCost'] = 'Maximum VP price';
$lang['configMaxDpCost'] = 'Maximum DP price';
$lang['configMaxGoldCost'] = 'Maximum gold price';
$lang['configRequestTtl'] = 'Request lifetime in seconds';

$lang['manifestName'] = 'Teleport hub';
$lang['manifestDescription'] = 'Native CI4 character teleportation with VP, DP and gold pricing.';

$lang['permissionEdit'] = 'Edit teleport locations.';

$lang['permissionRemove'] = 'Delete teleport locations.';

$lang['permissionView'] = 'View and use the teleport hub.';

$lang['permissionViewAdmin'] = 'View teleport-location administration.';

$lang['permissionAdd'] = 'Create teleport locations.';

return $lang;
