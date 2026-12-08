<?php

declare(strict_types=1);

use FusionGen\Emulators\EmulatorRegistry;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../modules/gm/Infrastructure/TicketRepository.php';

final class SchemaOwnershipResult extends CodeIgniter\Database\MySQLi\Result
{
    public function __construct() {}
}
final class SchemaOwnershipConnection extends CodeIgniter\Database\MySQLi\Connection
{
    public array $fields = [];
    public array $queries = [];
    public function __construct() {}
    public function tableExists(string $tableName, bool $cached = true): bool { return isset($this->fields[$tableName]); }
    public function getFieldNames($tableName) { return $this->fields[$tableName]; }
    public function query(string $sql, $binds = null, bool $setEscapeFlags = true, string $queryClass = '') {
        $this->queries[] = $sql;
        return new SchemaOwnershipResult();
    }
}

foreach (EmulatorRegistry::slugs() as $slug) {
    $core = EmulatorRegistry::for($slug);
    $groups = (new ReflectionProperty($core, 'columns'))->getValue($core);
    foreach ($groups as $table => $columns) {
        if (!$core->hasTable($table)) throw new RuntimeException($slug . ': orphan column group ' . $table);
    }
    foreach ($core->tableMappings() as $logical => $physical) {
        $expected = in_array($logical, ['account','account_access','account_banned','ip_banned','battlenet_accounts','account_logons'], true)
            ? 'auth' : (in_array($logical, ['item_template','creature_template'], true) ? 'world' : 'characters');
        if ($core->databaseForTable($logical) !== $expected) throw new RuntimeException($slug . ': wrong DB for ' . $logical);
    }
    foreach ($core->queryMappings() as $name => $sql) {
        if (!in_array($core->databaseForQuery($name), ['auth','characters','world'], true)) throw new RuntimeException('Invalid query DB.');
    }
    $databases = ['characters' => new SchemaOwnershipConnection(), 'world' => new SchemaOwnershipConnection()];
    foreach ($core->tableMappings() as $logical => $physical) {
        $database = $core->databaseForTable($logical);
        if ($database !== 'auth') $databases[$database]->fields[$physical] = array_unique([
            ...($databases[$database]->fields[$physical] ?? []), ...array_values($core->columnMappings($logical)),
        ]);
    }
    $diagnostic = new FusionGen\Realms\RealmSchemaDiagnostic();
    if ($diagnostic->inspect($core, $databases['characters'], $databases['world']) !== []) {
        throw new RuntimeException($slug . ': Auth-only tables were incorrectly inspected in realm DBs.');
    }
    foreach ($core->queryMappings() as $name => $sql) {
        $database = $core->databaseForQuery($name);
        $found = in_array('EXPLAIN ' . rtrim($sql, "; \t\n\r\0\x0B"), $databases[$database === 'world' ? 'world' : 'characters']->queries, true);
        if ($found !== ($database !== 'auth')) throw new RuntimeException($slug . ': wrong query connection for ' . $name);
    }
    unset($databases['world']->fields[$core->table('item_template')]);
    $issues = $diagnostic->inspect($core, $databases['characters'], $databases['world']);
    if (count($issues) !== 1 || $issues[0]['database'] !== 'world' || $issues[0]['kind'] !== 'table') throw new RuntimeException('Missing world table must remain visible.');
}
$ticket = EmulatorRegistry::for('trinity_cata_preservation');
foreach (['ticketId','guid','message','createTime'] as $name) {
    if (!$ticket->hasColumn('gm_tickets', $name)) throw new RuntimeException('Preservation ticket mapping is incomplete: ' . $name);
}
$tickets = (new ReflectionClass(Modules\Gm\Infrastructure\TicketRepository::class))->newInstanceWithoutConstructor();
if (!$tickets->supported(new FusionGen\Realms\RealmDescriptor(1, 'Fixture', 'trinity_cata_preservation', 3))) {
    throw new RuntimeException('GM ticket consumer must support Preservation after fixing the logical column group.');
}
$diagnostic = file_get_contents(__DIR__ . '/../app/FusionGen/Realms/RealmSchemaDiagnostic.php');
if (!str_contains($diagnostic, 'databaseForTable($logical)') || !str_contains($diagnostic, 'databaseForQuery($name)')) {
    throw new RuntimeException('Schema diagnostics must honor definition database ownership.');
}
echo "Emulator schema ownership passed for all 23 core definitions.\n";
