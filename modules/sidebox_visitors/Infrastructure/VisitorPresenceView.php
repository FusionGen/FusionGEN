<?php

declare(strict_types=1);

namespace Modules\SideboxVisitors\Infrastructure;

use FusionGen\Rendering\SmartyRenderer;
use Modules\SideboxVisitors\Services\VisitorPresenceTracker;

/** Uses one presentation path for the initial sidebox and AJAX fragments. */
final class VisitorPresenceView
{
    /** @param array{online_window_seconds: int, refresh_interval: int, max_members: int} $configuration */
    public function __construct(
        private readonly VisitorPresenceRepository $presence,
        private readonly VisitorPresenceTracker $tracker,
        private readonly SmartyRenderer $smarty,
        private readonly array $configuration,
    ) {
    }

    public function sidebox(int $placementId): string
    {
        return $this->smarty->render($this->views(), 'sidebox.tpl', [
            'statusUrl' => site_url('sidebox_visitors/status') . '?id=' . $placementId,
            'refreshInterval' => $this->configuration['refresh_interval'],
            'loading' => (string) lang('SideboxVisitors.loading'),
            'unavailable' => (string) lang('SideboxVisitors.unavailable'),
        ]);
    }

    public function fragment(bool $details): string
    {
        return $this->smarty->render($this->views(), 'fragment.tpl', $this->data($details));
    }

    /** @return array<string, mixed> */
    private function data(bool $details): array
    {
        $this->tracker->touch();
        $cutoff = time() - $this->configuration['online_window_seconds'];
        $summary = $this->presence->summary($cutoff);
        $members = $details
            ? array_map(static fn (array $member): array => $member + [
                'url' => site_url('profile/' . $member['accountId']),
            ], $this->presence->members($cutoff, $this->configuration['max_members']))
            : [];

        return [
            'summary' => sprintf(
                (string) lang(
                    $summary['total'] === 1
                        ? 'SideboxVisitors.oneVisitorOnline'
                        : 'SideboxVisitors.manyVisitorsOnline',
                ),
                $summary['total'],
            ),
            'guestSummary' => sprintf(
                (string) lang(
                    $summary['guests'] === 1
                        ? 'SideboxVisitors.oneGuestOnline'
                        : 'SideboxVisitors.manyGuestsOnline',
                ),
                $summary['guests'],
            ),
            'members' => $members,
            'hasMembers' => $members !== [],
            'hasGuests' => $summary['guests'] > 0,
            'hasVisitors' => $summary['total'] > 0,
            'showDetails' => $details,
            'text' => [
                'who' => (string) lang('SideboxVisitors.who'),
                'hide' => (string) lang('SideboxVisitors.hide'),
                'nobody' => (string) lang('SideboxVisitors.nobody'),
            ],
        ];
    }

    private function views(): string
    {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views';
    }
}
