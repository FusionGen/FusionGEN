<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** Optional manual/diagnostic CLI runner. Automatic backups are visitor-triggered. */
final class BackupsRun extends BaseCommand
{
    protected $group = 'FusionGEN';
    protected $name = 'backups:run';
    protected $description = 'Run queued/due database backups using per-database ACP policies.';
    protected $options = ['--dry-run' => 'List due targets without dumping, rotating or consuming requests.'];

    public function run(array $params)
    {
        try {
            $result = module_service('admin', 'databaseBackups')->run(CLI::getOption('dry-run') !== null);
            CLI::write(json_encode($result, JSON_THROW_ON_ERROR));
            return $result['failed'] === [] ? EXIT_SUCCESS : EXIT_ERROR;
        } catch (\Throwable) {
            CLI::error('Database backup runner unavailable. Check CMS configuration, private storage, encryption key and native dump client.');
            return EXIT_ERROR;
        }
    }
}
