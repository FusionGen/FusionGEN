<?php

declare(strict_types=1);

namespace Modules\SideboxDonationGoal;

use Config\App;
use DateTimeImmutable;
use DateTimeZone;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Sideboxes\SideboxInstance;
use FusionGen\Sideboxes\SideboxProvider;
use Modules\SideboxDonationGoal\Infrastructure\MonthlyDonationReader;
use Throwable;

/** Conventional provider for a donation-goal sidebox placement. */
final class Sidebox implements SideboxProvider
{
    public function render(SideboxInstance $sidebox): string
    {
        return $this->renderer()->render(__DIR__ . DIRECTORY_SEPARATOR . 'Views', 'sidebox.tpl', [
            'contentUrl' => site_url('sidebox_donation_goal/content') . '?id=' . $sidebox->id,
            'loading' => (string) lang('SideboxDonationGoal.loading'),
            'unavailable' => (string) lang('SideboxDonationGoal.unavailable'),
        ]);
    }

    public function content(): string
    {
        $configuration = $this->configuration();
        $now = $this->now();
        $current = $this->reader()->amount($now->format('Y-m'));
        $goal = $configuration['goal'];

        return $this->renderer()->render(__DIR__ . DIRECTORY_SEPARATOR . 'Views', 'fragment.tpl', [
            'currencySign' => $configuration['currency_sign'],
            'current' => $current,
            'goal' => $goal,
            'percentage' => $this->percentage($current, $goal),
            'monthKey' => 'month' . $now->format('n'),
            'year' => $now->format('Y'),
        ]);
    }

    /** @return array{currency_sign: string, goal: int} */
    private function configuration(): array
    {
        $configuration = require __DIR__ . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'DonationGoal.php';
        $configuration = is_array($configuration) ? $configuration : [];

        return [
            'currency_sign' => is_string($configuration['currency_sign'] ?? null)
                ? mb_substr($configuration['currency_sign'], 0, 8)
                : '$',
            'goal' => is_int($configuration['goal'] ?? null)
                ? max(1, min(100000000, $configuration['goal']))
                : 100,
        ];
    }

    private function now(): DateTimeImmutable
    {
        try {
            return new DateTimeImmutable('now', new DateTimeZone(config(App::class)->appTimezone));
        } catch (Throwable) {
            return new DateTimeImmutable('now', new DateTimeZone('UTC'));
        }
    }

    private function percentage(int $current, int $goal): int
    {
        return max(0, min(100, (int) round(($current / $goal) * 100)));
    }

    private function reader(): MonthlyDonationReader
    {
        return module_service('sidebox_donation_goal', 'monthlyDonation');
    }

    private function renderer(): SmartyRenderer
    {
        return service('smartyRenderer');
    }
}
