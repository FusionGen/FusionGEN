<?php

declare(strict_types=1);

namespace Modules\SideboxTop\Infrastructure;

use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmRegistry;

/** Validates the operator-owned sidebox configuration and resolves its realms. */
final class TopConfiguration
{
    /** @var array<string, mixed> */
    private array $configuration;

    public function __construct(
        private readonly RealmRegistry $realms,
        string $configurationFile,
    ) {
        $configuration = require $configurationFile;
        $this->configuration = is_array($configuration) ? $configuration : [];
    }

    public function playerLimit(): int
    {
        $limit = $this->configuration['player_limit'] ?? null;

        return is_int($limit) ? max(1, min(50, $limit)) : 6;
    }

    public function cacheSeconds(): int
    {
        $seconds = $this->configuration['cache_seconds'] ?? null;

        return is_int($seconds) ? max(0, min(86_400, $seconds)) : 43_200;
    }

    /** @return list<RealmDescriptor> */
    public function configuredRealms(): array
    {
        $configured = $this->configuration['realm_ids'] ?? [];
        if ($configured === []) {
            return array_slice($this->realms->all(), 0, 100);
        }
        if (is_int($configured) || is_string($configured)) {
            $configured = [$configured];
        }
        if (!is_array($configured)) {
            return [];
        }

        $realms = [];
        foreach (array_slice($configured, 0, 100) as $realmId) {
            $realmId = $this->realmId($realmId);
            if ($realmId === null || isset($realms[$realmId])) {
                continue;
            }
            $realm = $this->realms->find($realmId);
            if ($realm !== null) {
                $realms[$realmId] = $realm;
            }
        }

        return array_values($realms);
    }

    public function realm(int $realmId): ?RealmDescriptor
    {
        foreach ($this->configuredRealms() as $realm) {
            if ($realm->id === $realmId) {
                return $realm;
            }
        }

        return null;
    }

    private function realmId(mixed $value): ?int
    {
        if (!is_int($value) && !(is_string($value) && ctype_digit($value))) {
            return null;
        }
        $value = (int) $value;

        return $value > 0 && $value <= 4_294_967_295 ? $value : null;
    }
}
