<?php

declare(strict_types=1);

namespace FusionGen\Modules;

use InvalidArgumentException;

/** Resolves validated module dependencies without loading module PHP. */
final class ModuleDependencyGraph
{
    /**
     * @param array<string, array{
     *     path: string,
     *     manifest_hash: string,
     *     manifest: array<string, mixed>
     * }> $modules
     */
    public function __construct(private readonly array $modules)
    {
    }

    /**
     * @param list<array{slug: string, path: string, manifest: array<string, mixed>}> $modules
     */
    public static function fromDiscovered(array $modules): self
    {
        $indexed = [];
        foreach ($modules as $module) {
            $indexed[$module['slug']] = [
                'path' => $module['path'],
                'manifest_hash' => '',
                'manifest' => $module['manifest'],
            ];
        }

        return new self($indexed);
    }

    /** @return array<string, string> */
    public function requirements(string $slug): array
    {
        $requires = $this->modules[$slug]['manifest']['requires'] ?? [];

        return is_array($requires) ? $requires : [];
    }

    /** @return list<string> Dependencies first, requested module last. */
    public function activationOrder(string $slug): array
    {
        $order = [];
        $visiting = [];
        $visited = [];
        $this->visit($slug, $order, $visiting, $visited);

        return $order;
    }

    /**
     * Returns enabled direct and transitive dependents in deterministic order.
     *
     * @param array<string, array<string, mixed>> $records
     * @return list<string>
     */
    public function enabledDependents(string $slug, array $records): array
    {
        $dependents = [];
        $queue = [$slug];
        while ($queue !== []) {
            $dependency = array_shift($queue);
            foreach (array_keys($this->modules) as $candidate) {
                if (
                    isset($dependents[$candidate])
                    || ($records[$candidate]['state'] ?? null) !== 'enabled'
                    || !array_key_exists($dependency, $this->requirements($candidate))
                ) {
                    continue;
                }

                $dependents[$candidate] = true;
                $queue[] = $candidate;
            }
        }

        $result = array_keys($dependents);
        sort($result);

        return $result;
    }

    /** @param array<string, array<string, mixed>> $records */
    public function runtimeDependenciesSatisfied(string $slug, array $records): bool
    {
        try {
            $order = $this->activationOrder($slug);
        } catch (ModuleDependencyException|InvalidArgumentException) {
            return false;
        }

        foreach ($order as $dependency) {
            if ($dependency === $slug) {
                continue;
            }
            if (($records[$dependency]['state'] ?? null) !== 'enabled') {
                return false;
            }
        }

        return true;
    }

    public static function isValidConstraint(string $constraint): bool
    {
        if ($constraint === '*') {
            return true;
        }

        $parts = explode(',', $constraint);
        if ($parts === []) {
            return false;
        }
        foreach ($parts as $part) {
            if (preg_match(
                '/^(?:>=|<=|>|<|==|=|!=)?[0-9A-Za-z][0-9A-Za-z.+_-]*$/',
                trim($part),
            ) !== 1) {
                return false;
            }
        }

        return true;
    }

    public static function accepts(string $version, string $constraint): bool
    {
        if ($constraint === '*') {
            return true;
        }

        foreach (explode(',', $constraint) as $part) {
            $part = trim($part);
            if (!preg_match('/^(>=|<=|>|<|==|=|!=)?(.+)$/', $part, $matches)) {
                return false;
            }
            $operator = $matches[1] !== '' ? $matches[1] : '==';
            if ($operator === '=') {
                $operator = '==';
            }
            if (!version_compare($version, $matches[2], $operator)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param list<string> $order
     * @param array<string, int> $visiting
     * @param array<string, true> $visited
     */
    private function visit(
        string $slug,
        array &$order,
        array &$visiting,
        array &$visited,
    ): void {
        if (isset($visited[$slug])) {
            return;
        }
        if (isset($visiting[$slug])) {
            $cycle = array_slice(array_keys($visiting), $visiting[$slug]);
            $cycle[] = $slug;

            throw ModuleDependencyException::cycle($slug, $cycle);
        }
        if (!isset($this->modules[$slug])) {
            throw new InvalidArgumentException(sprintf('Unknown module "%s".', $slug));
        }

        $visiting[$slug] = count($visiting);
        foreach ($this->requirements($slug) as $dependency => $constraint) {
            if (!isset($this->modules[$dependency])) {
                throw ModuleDependencyException::missing($slug, $dependency);
            }

            $version = (string) ($this->modules[$dependency]['manifest']['version'] ?? '');
            if (!self::accepts($version, $constraint)) {
                throw ModuleDependencyException::incompatible(
                    $slug,
                    $dependency,
                    $constraint,
                    $version,
                );
            }
            $this->visit($dependency, $order, $visiting, $visited);
        }
        unset($visiting[$slug]);
        $visited[$slug] = true;
        $order[] = $slug;
    }
}
