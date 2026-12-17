<?php

declare(strict_types=1);

namespace CodeIgniter\Database {
    abstract class Migration
    {
        public function __construct(protected object $db)
        {
        }
    }
}

namespace {
    use App\Database\Migrations\NormalizeRealmEmulatorSlugs;
    use FusionGen\Emulators\AccountPasswordScheme;
    use FusionGen\Emulators\EmulatorCredentialCodec;
    use FusionGen\Emulators\EmulatorRegistry;

    require __DIR__ . '/../vendor/autoload.php';
    require __DIR__ . '/../app/Database/Migrations/2026-08-11-000008_NormalizeRealmEmulatorSlugs.php';

    $database = new class {
        public array $rows = [
            ['id' => 1, 'emulator' => 'mop_soap'],
            ['id' => 2, 'emulator' => 'skyfire'],
            ['id' => 3, 'emulator' => 'skyfire_old'],
            ['id' => 4, 'emulator' => 'trinity_rbac_soap'],
        ];

        public function tableExists(string $name): bool
        {
            return $name === 'realms';
        }

        public function table(string $name): object
        {
            if ($name !== 'realms') {
                throw new RuntimeException('Normalization must not write authentication tables.');
            }

            return new class ($this) {
                private string $old;

                public function __construct(private object $database)
                {
                }

                public function where(string $column, string $value): self
                {
                    if ($column !== 'emulator') {
                        throw new RuntimeException('Unexpected normalization filter.');
                    }
                    $this->old = $value;

                    return $this;
                }

                public function update(array $values): bool
                {
                    if (array_keys($values) !== ['emulator']) {
                        throw new RuntimeException('Normalization must change only the emulator slug.');
                    }
                    foreach ($this->database->rows as &$row) {
                        if ($row['emulator'] === $this->old) {
                            $row['emulator'] = $values['emulator'];
                        }
                    }
                    unset($row);

                    return true;
                }
            };
        }
    };

    $migration = new NormalizeRealmEmulatorSlugs($database);
    $migration->up();
    if (array_column($database->rows, 'emulator') !== ['skyfire_old', 'skyfire', 'skyfire_old', 'trinity']) {
        throw new RuntimeException('Legacy MoP must map to SHA-1 SkyFire without changing modern SkyFire realms.');
    }
    $first = $database->rows;
    $migration->up();
    if ($database->rows !== $first) {
        throw new RuntimeException('Emulator normalization must be idempotent.');
    }

    $legacy = EmulatorRegistry::for($database->rows[0]['emulator'])->accountCredentials;
    if ($legacy === null || $legacy->scheme !== AccountPasswordScheme::ShaPassHash) {
        throw new RuntimeException('Imported MoP realms must retain the SHA-1 credential scheme.');
    }
    $username = 'LegacyFixture';
    $password = 'FixturePass123';
    $record = ['sha_pass_hash' => strtoupper(sha1(strtoupper($username) . ':' . strtoupper($password)))];
    $codec = new EmulatorCredentialCodec($legacy);
    if (!$codec->matches($record, $username, $password)
        || $codec->matches($record, $username, 'IncorrectPass')) {
        throw new RuntimeException('Imported SHA-1 accounts must accept only the correct password.');
    }

    echo "V2 SkyFire upgrade passed: legacy SHA-1 login, modern realm preservation, idempotency and realm-only writes.\n";
}
