<?php

declare(strict_types=1);

namespace FusionGen\Packages;

use CodeIgniter\CodeIgniter;
use FusionGen\Modules\ModuleDependencyGraph;
use FusionGen\Updates\InstalledRelease;

/** Enforces optional module requirements against the running CMS platform. */
final readonly class PlatformRequirementChecker
{
    /** @param array{fusiongen: string, php: string, codeigniter: string} $versions */
    public function __construct(private array $versions)
    {
    }

    public static function current(string $releaseFile): self
    {
        $release = InstalledRelease::fromFile($releaseFile);

        return new self([
            'fusiongen' => $release->version,
            'php' => PHP_VERSION,
            'codeigniter' => CodeIgniter::CI_VERSION,
        ]);
    }

    /**
     * @param array<string, mixed> $manifest
     * @return list<array{component: string, required: string, installed: string}>
     */
    public function failures(array $manifest): array
    {
        $requirements = $manifest['platform'] ?? [];
        if (!is_array($requirements)) {
            return [];
        }

        $failures = [];
        foreach ($requirements as $component => $constraint) {
            if (
                !is_string($component)
                || !isset($this->versions[$component])
                || !is_string($constraint)
            ) {
                continue;
            }
            $installed = $this->versions[$component];
            if (ModuleDependencyGraph::accepts($installed, $constraint)) {
                continue;
            }
            $failures[] = [
                'component' => $component,
                'required' => $constraint,
                'installed' => $installed,
            ];
        }

        return $failures;
    }

    /** @param array<string, mixed> $manifest */
    public function assertCompatible(string $module, array $manifest): void
    {
        $failures = $this->failures($manifest);
        if ($failures !== []) {
            throw new PlatformRequirementException($module, $failures);
        }
    }
}
