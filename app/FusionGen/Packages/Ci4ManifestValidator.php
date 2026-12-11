<?php

declare(strict_types=1);

namespace FusionGen\Packages;

use CodeIgniter\Validation\ValidationInterface;
use FusionGen\Modules\ModuleDependencyGraph;
use FusionGen\Themes\ThemeArea;
use InvalidArgumentException;

/** Validates package metadata with CodeIgniter 4's strict validation service. */
final class Ci4ManifestValidator implements ManifestValidator
{
    public function __construct(private readonly ValidationInterface $validation)
    {
    }

    public function validate(PackageType $type, string $slug, array $manifest): void
    {
        if (array_key_exists('enabled', $manifest)) {
            throw new InvalidArgumentException(sprintf(
                '%s manifest "%s" must not control its activation state.',
                ucfirst($type->value),
                $slug,
            ));
        }
        if ($type === PackageType::Module && array_key_exists('configuration', $manifest)) {
            throw new InvalidArgumentException(sprintf(
                'Module manifest "%s" must not contain configuration; use the module Config directory.',
                $slug,
            ));
        }
        if ($type === PackageType::Module && array_key_exists('roles', $manifest)) {
            throw new InvalidArgumentException(sprintf(
                'Module manifest "%s" must not contain roles; assign permissions directly to groups.',
                $slug,
            ));
        }

        $rules = [
            'name' => 'required|max_length[120]',
            'version' => 'permit_empty|max_length[50]|regex_match[/^[0-9A-Za-z][0-9A-Za-z.+_-]*$/]',
            'description' => 'permit_empty|max_length[1000]',
        ];

        $this->validation->reset()->setRules($rules);

        if (!$this->validation->run($manifest)) {
            throw new InvalidArgumentException(sprintf(
                '%s manifest "%s" is invalid: %s',
                ucfirst($type->value),
                $slug,
                implode(' ', $this->validation->getErrors()),
            ));
        }
        if (
            !$this->isLanguageKey($manifest['name'] ?? null)
            || !$this->isLanguageKey($manifest['description'] ?? null)
        ) {
            throw new InvalidArgumentException(sprintf(
                '%s manifest "%s" must use language keys for its name and description.',
                ucfirst($type->value),
                $slug,
            ));
        }

        if ($type === PackageType::Module) {
            $this->validatePlatform($slug, $manifest);
            $this->validateDependencies($slug, $manifest);
            $this->validatePermissionMetadata($slug, $manifest);
            $this->validateAdminMetadata($slug, $manifest);
        } elseif (
            isset($manifest['area'])
            && (!is_string($manifest['area']) || ThemeArea::tryFrom($manifest['area']) === null)
        ) {
            throw new InvalidArgumentException(sprintf(
                'Theme manifest "%s" has an invalid area.',
                $slug,
            ));
        }
    }

    /** @param array<string, mixed> $manifest */
    private function validatePlatform(string $module, array $manifest): void
    {
        if (!array_key_exists('platform', $manifest)) {
            return;
        }
        $platform = $manifest['platform'];
        if (!is_array($platform) || $platform === []) {
            throw new InvalidArgumentException(sprintf(
                'Module manifest "%s" has invalid platform requirements.',
                $module,
            ));
        }
        foreach ($platform as $component => $constraint) {
            if (
                !is_string($component)
                || !in_array($component, ['fusiongen', 'php', 'codeigniter'], true)
                || !is_string($constraint)
                || !ModuleDependencyGraph::isValidConstraint($constraint)
            ) {
                throw new InvalidArgumentException(sprintf(
                    'Module manifest "%s" has an invalid platform requirement "%s".',
                    $module,
                    (string) $component,
                ));
            }
        }
    }

    /** @param array<string, mixed> $manifest */
    private function validateDependencies(string $module, array $manifest): void
    {
        if (!array_key_exists('requires', $manifest)) {
            return;
        }
        if (!is_array($manifest['requires'])) {
            throw new InvalidArgumentException(sprintf(
                'Module manifest "%s" has invalid dependency metadata.',
                $module,
            ));
        }

        foreach ($manifest['requires'] as $dependency => $constraint) {
            if (
                !is_string($dependency)
                || preg_match('/^[a-z][a-z0-9_-]*$/', $dependency) !== 1
                || $dependency === $module
                || !is_string($constraint)
                || !ModuleDependencyGraph::isValidConstraint($constraint)
            ) {
                throw new InvalidArgumentException(sprintf(
                    'Module manifest "%s" has invalid dependency "%s".',
                    $module,
                    (string) $dependency,
                ));
            }
        }
    }

    /** @param array<string, mixed> $manifest */
    private function validatePermissionMetadata(string $module, array $manifest): void
    {
        if (
            !array_key_exists('permissions', $manifest)
            || !is_array($manifest['permissions'])
            || $manifest['permissions'] === []
        ) {
            throw new InvalidArgumentException(sprintf('Module manifest "%s" has invalid permissions metadata.', $module));
        }

        foreach ($manifest['permissions'] as $slug => $definition) {
            if (
                !is_string($slug)
                || !preg_match('/^[a-z][A-Za-z0-9_-]*$/', $slug)
                || !is_array($definition)
                || !array_key_exists('default', $definition)
                || !is_bool($definition['default'])
                || !$this->isLanguageKey($definition['description'] ?? null)
            ) {
                throw new InvalidArgumentException(sprintf('Module manifest "%s" has invalid permission "%s".', $module, (string) $slug));
            }
        }
    }

    /** @param array<string, mixed> $manifest */
    private function validateAdminMetadata(string $module, array $manifest): void
    {
        if (!isset($manifest['admin'])) {
            return;
        }
        if (!is_array($manifest['admin'])) {
            throw new InvalidArgumentException(sprintf('Module manifest "%s" has invalid admin metadata.', $module));
        }
        $permissions = is_array($manifest['permissions'] ?? null) ? $manifest['permissions'] : [];
        foreach ($manifest['admin'] as $section) {
            $links = is_array($section) ? ($section['links'] ?? null) : null;
            if (!is_array($section) || !$this->isLanguageKey($section['label'] ?? null) || !$this->isIcon($section['icon'] ?? null) || !is_array($links)) {
                throw new InvalidArgumentException(sprintf('Module manifest "%s" has invalid admin menu metadata.', $module));
            }
            if (array_key_exists('group', $section) && (
                !is_string($section['group'])
                || preg_match('/^[a-z][a-z0-9_-]{0,63}$/', $section['group']) !== 1
            )) {
                throw new InvalidArgumentException(sprintf('Module manifest "%s" has invalid admin menu group.', $module));
            }
            foreach ($links as $link) {
                if (
                    !is_array($link)
                    || !$this->isLanguageKey($link['label'] ?? null)
                    || !$this->isIcon($link['icon'] ?? null)
                    || !is_string($link['route'] ?? null)
                    || preg_match('/^[a-z][a-z0-9_]*(?:\.[a-z][a-z0-9_]*)+$/', $link['route']) !== 1
                    || !is_string($link['permission'] ?? null)
                    || !array_key_exists($link['permission'], $permissions)
                ) {
                    throw new InvalidArgumentException(sprintf('Module manifest "%s" has invalid admin menu link metadata.', $module));
                }
            }
        }
    }

    private function isLanguageKey(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[A-Za-z][A-Za-z0-9_]*(?:\.[A-Za-z][A-Za-z0-9_]*)+$/', $value) === 1;
    }

    private function isIcon(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[a-z][a-z0-9-]{0,63}$/', $value) === 1;
    }
}
