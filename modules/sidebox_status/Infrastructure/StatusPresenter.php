<?php

declare(strict_types=1);

namespace Modules\SideboxStatus\Infrastructure;

use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmRegistry;

/** Creates small, escaped-view-ready status records for the sidebox and AJAX API. */
final class StatusPresenter
{
    public function __construct(
        private readonly RealmRegistry $realms,
        private readonly RealmPopulationReader $populations,
        private readonly ?RealmUptimeReader $uptimes = null,
    ) {
    }

    /** @return list<array{name: string, online: bool, count: int|null, capacity: int, hasCapacity: bool, percentage: int, hasUptime: bool, uptimeSeconds: int, uptime: string}> */
    public function realms(): array
    {
        return array_map($this->present(...), $this->realms->all());
    }

    /** @return array{name: string, online: bool, count: int|null, capacity: int, hasCapacity: bool, percentage: int, hasUptime: bool, uptimeSeconds: int, uptime: string} */
    private function present(RealmDescriptor $realm): array
    {
        $population = $this->populations->snapshot($realm);
        $uptime = $population['online'] ? $this->uptimes?->seconds($realm) : null;

        return [
            'name' => $realm->name,
            'online' => $population['online'],
            'count' => $population['count'],
            'capacity' => $population['capacity'],
            'hasCapacity' => $population['capacity'] > 0,
            'percentage' => $population['count'] !== null && $population['capacity'] > 0
                ? max(0, min(100, (int) round(($population['count'] / $population['capacity']) * 100)))
                : 0,
            'hasUptime' => $uptime !== null,
            'uptimeSeconds' => $uptime ?? 0,
            'uptime' => $uptime !== null ? $this->formatUptime($uptime) : '',
        ];
    }

    private function formatUptime(int $seconds): string
    {
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $parts = [];
        if ($days > 0) {
            $parts[] = $days . 'd';
        }
        if ($hours > 0 || $days > 0) {
            $parts[] = $hours . 'h';
        }
        $parts[] = $minutes . 'm';
        $parts[] = ($seconds % 60) . 's';

        return implode(' ', $parts);
    }
}
