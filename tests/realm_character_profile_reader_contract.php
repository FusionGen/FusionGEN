<?php

declare(strict_types=1);

$source = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Realms/RealmCharacterProfileReader.php');
$services = (string) file_get_contents(__DIR__ . '/../app/Config/Services.php');

foreach (['table(\'characters\')', 'table(\'character_stats\')', 'query(\'get_inventory_item\')', 'table(\'guild_member\')', 'column(\'characters\', \'guid\')'] as $expected) {
    if (!str_contains($source, $expected)) {
        throw new RuntimeException('Native character profile reader is incomplete: ' . $expected);
    }
}
foreach (['SELECT *', 'normalizeCharacter(', "hasColumn('characters', \$field)"] as $expected) {
    if (!str_contains($source, $expected)) {
        throw new RuntimeException('Character profile full-row emulator normalization is incomplete: ' . $expected);
    }
}
if (!str_contains($services, 'function realmCharacterProfileReader')) {
    throw new RuntimeException('Character profile reader must be available as a CI4 service.');
}

echo "Realm character profile reader contract passed.\n";
