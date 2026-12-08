<?php

declare(strict_types=1);

use FusionGen\Realms\RealmDescriptor;

require __DIR__ . '/../app/FusionGen/Realms/RealmDescriptor.php';

$realm = new RealmDescriptor(2, 'Secondary Realm', 'azerothcore', 9);
if ($realm->id !== 2 || $realm->name !== 'Secondary Realm' || $realm->emulator !== 'azerothcore' || $realm->expansion !== 9) {
    throw new RuntimeException('Realm metadata must retain ID, display name and emulator selection.');
}
if ($realm->cacheIdentity() !== '2_azerothcore_9') {
    throw new RuntimeException('Realm cache identities must change with emulator or expansion metadata.');
}
if ($realm->availableClassIds() !== [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13]) {
    throw new RuntimeException('Dragonflight realms must expose every class through Evoker.');
}
if ((new RealmDescriptor(3, 'Vanilla', 'vmangos', 0))->availableClassIds() !== [1, 2, 3, 4, 5, 7, 8, 9, 11]) {
    throw new RuntimeException('Vanilla realms must not expose expansion-only classes.');
}
if (in_array(10, (new RealmDescriptor(4, 'Wrath', 'trinity', 2))->availableClassIds(), true)) {
    throw new RuntimeException('Wrath realms must not expose Monk.');
}
if (!in_array(13, (new RealmDescriptor(5, 'Midnight', 'trinity_mid', 11))->availableClassIds(), true)) {
    throw new RuntimeException('Midnight realms must expose Evoker.');
}

try {
    new RealmDescriptor(0, 'Invalid', 'azerothcore');
    throw new RuntimeException('A realm without a positive ID must be rejected.');
} catch (InvalidArgumentException) {
}

try {
    new RealmDescriptor(1, 'Invalid', '');
    throw new RuntimeException('A realm without an emulator must be rejected.');
} catch (InvalidArgumentException) {
}

try {
    new RealmDescriptor(1, 'Invalid', 'trinity_mid', 12);
    throw new RuntimeException('An unknown realm expansion must be rejected.');
} catch (InvalidArgumentException) {
}

echo "Realm descriptor contract passed.\n";
