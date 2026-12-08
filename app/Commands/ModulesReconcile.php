<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** Reconciles module sources, dependencies, migrations, states, and assets. */
final class ModulesReconcile extends BaseCommand
{
    protected $group = 'FusionGEN';
    protected $name = 'modules:reconcile';
    protected $description = 'Reconcile module sources, dependencies, migrations, states, and assets.';

    public function run(array $params)
    {
        $result = service('moduleManager')->reconcile();

        CLI::write(sprintf(
            'Modules reconciled: %d discovered, %d orphaned.',
            $result['discovered'],
            $result['orphaned'],
        ), 'green');

        return EXIT_SUCCESS;
    }
}
