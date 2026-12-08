<?php

declare(strict_types=1);

namespace FusionGen\Authorization;

use FusionGen\Modules\ModuleRuntimeRegistry;

/** Reads permission defaults only from enabled, CI4-validated module manifests. */
final class ManifestPermissionDefinitionRepository implements PermissionDefinitionReader
{
    /** @var array<string, PermissionDefinition>|null */
    private ?array $definitions = null;

    public function __construct(
        private readonly ModuleRuntimeRegistry $runtime,
    ) {
    }

    public function find(Permission $permission): ?PermissionDefinition
    {
        $this->definitions ??= $this->loadDefinitions();

        return $this->definitions[$permission->id()] ?? null;
    }

    /** @return array<string, PermissionDefinition> */
    private function loadDefinitions(): array
    {
        $definitions = [];
        foreach ($this->runtime->enabled() as $module) {
            $slug = $module['slug'];
            $permissions = $module['manifest']['permissions'] ?? [];
            if (!is_array($permissions)) {
                continue;
            }
            foreach ($permissions as $permission => $metadata) {
                if (!is_array($metadata) || !is_bool($metadata['default'] ?? null)) {
                    continue;
                }
                $definition = new PermissionDefinition(
                    new Permission($slug, $permission),
                    $metadata['default'],
                );
                $definitions[$definition->permission->id()] = $definition;
            }
        }

        return $definitions;
    }
}
