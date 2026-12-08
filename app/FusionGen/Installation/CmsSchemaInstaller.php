<?php

declare(strict_types=1);

namespace FusionGen\Installation;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/** Imports the CMS schema and safely resumes an interrupted installer bootstrap. */
final class CmsSchemaInstaller
{
    private const BOOTSTRAP_MARKER_TABLE = 'fg_installer_schema_state';

    public function __construct(
        private readonly BaseConnection $database,
        private readonly SqlStatementReader $statements,
        private readonly NativeMigrationInstaller $nativeMigrations,
        private readonly CmsSchemaVerifier $verifier,
        private readonly string $schemaPath,
    ) {
    }

    public function canInitialize(): bool
    {
        $this->database->resetDataCache();
        $tables = $this->database->listTables();
        if ($tables === [] || in_array(self::BOOTSTRAP_MARKER_TABLE, $tables, true)) {
            return true;
        }

        try {
            $this->verifier->verifyBootstrap();

            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    public function initialize(): void
    {
        $this->database->resetDataCache();
        $tables = $this->database->listTables();
        $isEmpty = $tables === [];
        $isInterruptedBootstrap = in_array(
            self::BOOTSTRAP_MARKER_TABLE,
            $tables,
            true,
        );

        if (!$isEmpty && !$isInterruptedBootstrap && !$this->hasBootstrapSchema()) {
            throw new RuntimeException('CMS database is not empty.');
        }

        if ($isEmpty || $isInterruptedBootstrap) {
            $this->createBootstrapMarker();

            foreach ($this->statements->fromFile($this->verifiedSchemaPath()) as $statement) {
                $this->database->query($statement);
            }

            $this->database->resetDataCache();
            if (!$this->database->tableExists('realms')) {
                throw new RuntimeException('CMS schema did not create the realms table.');
            }
        }

        $this->nativeMigrations->apply();
        $this->database->resetDataCache();
        $this->verifier->verifyBootstrap();
        $this->dropBootstrapMarker();
    }

    private function hasBootstrapSchema(): bool
    {
        try {
            $this->verifier->verifyBootstrap();

            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    private function createBootstrapMarker(): void
    {
        $this->database->query(
            'CREATE TABLE IF NOT EXISTS `' . self::BOOTSTRAP_MARKER_TABLE . '` ('
                . '`id` tinyint unsigned NOT NULL, '
                . '`started_at` datetime NOT NULL, '
                . 'PRIMARY KEY (`id`)'
                . ') ENGINE=InnoDB DEFAULT CHARSET=ascii',
        );
        $this->database->query(
            'INSERT INTO `' . self::BOOTSTRAP_MARKER_TABLE . '` (`id`, `started_at`) '
                . 'VALUES (1, NOW()) ON DUPLICATE KEY UPDATE `started_at` = VALUES(`started_at`)',
        );
        $this->database->resetDataCache();
    }

    private function dropBootstrapMarker(): void
    {
        $this->database->query(
            'DROP TABLE IF EXISTS `' . self::BOOTSTRAP_MARKER_TABLE . '`',
        );
        $this->database->resetDataCache();
    }

    private function verifiedSchemaPath(): string
    {
        $expected = realpath(ROOTPATH . 'install' . DIRECTORY_SEPARATOR . 'SQL' . DIRECTORY_SEPARATOR . 'database.sql');
        $actual = realpath($this->schemaPath);
        if ($expected === false || $actual === false || $actual !== $expected) {
            throw new RuntimeException('CMS schema path is invalid.');
        }

        return $actual;
    }
}
