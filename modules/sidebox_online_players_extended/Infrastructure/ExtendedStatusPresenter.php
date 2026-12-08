<?php

namespace Modules\SideboxOnlinePlayersExtended\Infrastructure;

use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmRegistry;

/** Produces escaped-view-ready online faction records for every configured realm. */
final class ExtendedStatusPresenter
{
    public function __construct(
        private readonly RealmRegistry $realms,
        private readonly RealmPopulationReader $populations,
    ) {
    }

    /** @return array{realms: list<array{name: string, online: bool, hasPopulation: bool, hasUptime: bool, uptime: string, total: int, alliance: int, horde: int, alliancePercent: int, hordePercent: int}>, total: int} */
    public function status(): array
    {
        $realms = array_map($this->present(...), $this->realms->all());

        return [
            'realms' => $realms,
            'total' => array_sum(array_column($realms, 'total')),
        ];
    }

    /** @return array{name: string, online: bool, hasPopulation: bool, hasUptime: bool, uptime: string, total: int, alliance: int, horde: int, alliancePercent: int, hordePercent: int} */
    private function present(RealmDescriptor $realm): array
    {
        $population = $this->populations->snapshot($realm);
        $hasPopulation = $population['total'] !== null
            && $population['alliance'] !== null
            && $population['horde'] !== null;
        $total = $hasPopulation ? $population['total'] : 0;
        $alliance = $hasPopulation ? $population['alliance'] : 0;
        $horde = $hasPopulation ? $population['horde'] : 0;
        $uptime = $population['uptime'];

        return [
            'name' => $realm->name,
            'online' => $population['online'],
            'hasPopulation' => $hasPopulation,
            'hasUptime' => $uptime !== null,
            'uptime' => $uptime !== null ? $this->formatUptime($uptime) : '',
            'total' => $total,
            'alliance' => $alliance,
            'horde' => $horde,
            'alliancePercent' => $this->percentage($alliance, $total),
            'hordePercent' => $this->percentage($horde, $total),
        ];
    }

    private function formatUptime(int $seconds): string
    {
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $parts = [];

        if ($days > 0) {
            $parts[] = (string) lang('SideboxOnlinePlayersExtended.uptimeDays', [$days]);
        }
        if ($hours > 0 || $days > 0) {
            $parts[] = (string) lang('SideboxOnlinePlayersExtended.uptimeHours', [$hours]);
        }
        $parts[] = (string) lang('SideboxOnlinePlayersExtended.uptimeMinutes', [$minutes]);

        return implode(' ', $parts);
    }

    private function percentage(int $value, int $total): int
    {
        if ($total === 0) {
            return 0;
        }

        return max(0, min(100, (int) round(($value / $total) * 100)));
    }
}
