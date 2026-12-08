<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use RuntimeException;

/** Explicitly rolls back a disabled module's database migrations. */
final class ModulesUninstall extends BaseCommand
{
    protected $group = 'FusionGEN';
    protected $name = 'modules:uninstall';
    protected $usage = 'modules:uninstall <module-slug> --force';
    protected $description = 'Permanently roll back all migrations owned by one disabled module.';
    protected $arguments = [
        'module-slug' => 'Lowercase module slug, for example example.',
    ];
    protected $options = [
        '--force' => 'Confirm permanent module-data removal.',
    ];

    public function run(array $params)
    {
        $slug = $params[0] ?? null;
        if (
            count($params) !== 1
            || !is_string($slug)
            || !preg_match('/^[a-z][a-z0-9_-]*$/', $slug)
        ) {
            CLI::error('Provide exactly one lowercase module slug.');

            return EXIT_USER_INPUT;
        }
        if (CLI::getOption('force') === null) {
            CLI::error('Add --force to confirm permanent module-data removal.');

            return EXIT_USER_INPUT;
        }

        try {
            $result = service('moduleManager')->uninstall($slug);
        } catch (RuntimeException $exception) {
            CLI::error($exception->getMessage());

            return EXIT_ERROR;
        }

        CLI::write(sprintf(
            'Module "%s" uninstalled. %d database migrations rolled back.',
            $slug,
            $result['migrations'],
        ), 'yellow');

        return EXIT_SUCCESS;
    }
}
