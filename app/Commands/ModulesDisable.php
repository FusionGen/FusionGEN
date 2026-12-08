<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use RuntimeException;

/** Disables one module without removing its database data. */
final class ModulesDisable extends BaseCommand
{
    protected $group = 'FusionGEN';
    protected $name = 'modules:disable';
    protected $usage = 'modules:disable <module-slug>';
    protected $description = 'Disable one module and remove only its Registry-owned public assets.';
    protected $arguments = ['module-slug' => 'Lowercase module slug, for example news.'];

    public function run(array $params)
    {
        $slug = $this->slug($params);
        if ($slug === null) {
            return EXIT_USER_INPUT;
        }

        try {
            $result = service('moduleManager')->disable($slug);
        } catch (RuntimeException $exception) {
            CLI::error($exception->getMessage());

            return EXIT_USER_INPUT;
        }

        CLI::write(sprintf(
            'Module "%s" disabled. Assets: %d copied, %d unchanged, %d removed.',
            $slug,
            $result['copied'],
            $result['unchanged'],
            $result['removed'],
        ), 'yellow');

        return EXIT_SUCCESS;
    }

    /** @param array<int|string, string|null> $params */
    private function slug(array $params): ?string
    {
        $slug = $params[0] ?? null;
        if (count($params) !== 1 || !is_string($slug) || !preg_match('/^[a-z][a-z0-9_-]*$/', $slug)) {
            CLI::error('Provide exactly one lowercase module slug.');

            return null;
        }

        return $slug;
    }
}
