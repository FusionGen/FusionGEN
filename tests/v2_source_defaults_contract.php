<?php

declare(strict_types=1);

use CodeIgniter\Database\MySQLi\{Connection, Result};
use FusionGen\Installation\V2DatabaseSource;

require __DIR__ . '/../vendor/autoload.php';

final class V2DefaultsResult extends Result
{
    public function __construct(private array $rows) {}
    public function getResultArray(): array { return $this->rows; }
    public function getRowArray(int $n = 0) { return $this->rows[$n] ?? null; }
}
final class V2DefaultsConnection extends Connection
{
    public string $extra = 'DEFAULT_GENERATED';
    public function __construct() {}
    public function query(string $sql, $binds = null, bool $setEscapeFlags = true, string $queryClass = '') {
        if ($sql === 'SHOW FULL TABLES') {
            return new V2DefaultsResult(array_map(static fn ($name) => [$name, 'BASE TABLE'], ['account_data','realms','articles','pages','acl_groups']));
        }
        if (str_starts_with($sql, 'SHOW CREATE TABLE ')) {
            $table = substr($sql, strlen('SHOW CREATE TABLE '));
            return new V2DefaultsResult([['name' => $table, 'sql' => 'CREATE TABLE ' . $table . ' (created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB']]);
        }
        if (str_starts_with($sql, 'SHOW FULL COLUMNS')) {
            return new V2DefaultsResult([['Field' => 'created_at', 'Type' => 'timestamp', 'Extra' => $this->extra]]);
        }
        return new V2DefaultsResult([['n' => 0]]);
    }
}
$database = new V2DefaultsConnection();
$source = (new ReflectionClass(V2DatabaseSource::class))->newInstanceWithoutConstructor();
(new ReflectionProperty($source, 'database'))->setValue($source, $database);
if (count($source->inventory()) !== 5) throw new RuntimeException('MySQL timestamp defaults must not be mistaken for generated columns.');
foreach (['VIRTUAL GENERATED', 'STORED GENERATED', 'DEFAULT_GENERATED STORED GENERATED'] as $extra) {
    $database->extra = $extra;
    try { $source->inventory(); throw new LogicException('Computed column accepted.'); }
    catch (RuntimeException $error) { if ($error->getMessage() !== 'upgradeUnsupportedObjects') throw $error; }
}
echo "V2 source defaults passed: MySQL timestamp defaults accepted, computed columns rejected.\n";
