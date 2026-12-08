<?php

declare(strict_types=1);

namespace Modules\SideboxCountdown;

use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Sideboxes\SideboxInstance;
use FusionGen\Sideboxes\SideboxProvider;

/** Renders a client-side countdown from bounded operator-owned configuration. */
final class Sidebox implements SideboxProvider
{
    private const MAX_MESSAGE_LENGTH = 160;
    private const MAX_TARGET_TIMESTAMP = 4_102_444_800;

    public function render(SideboxInstance $sidebox): string
    {
        $configuration = $this->configuration();
        $locale = service('request')->getLocale();
        $targetTimestamp = $this->targetTimestamp(
            $configuration['target_timestamp'] ?? null,
        );
        $serverTimestamp = (int) round(microtime(true) * 1_000);
        $configured = $targetTimestamp > 0;
        $completed = $configured && ($targetTimestamp * 1_000) <= $serverTimestamp;

        return $this->renderer()->render(
            __DIR__ . DIRECTORY_SEPARATOR . 'Views',
            'sidebox.tpl',
            [
                'configured' => $configured,
                'completed' => $completed,
                'targetTimestamp' => $targetTimestamp,
                'serverTimestamp' => $serverTimestamp,
                'showSeconds' => ($configuration['show_seconds'] ?? true) === true,
                'message' => $this->localizedText(
                    $configuration['message'] ?? null,
                    $locale,
                    (string) lang('SideboxCountdown.defaultMessage'),
                ),
                'completedMessage' => $this->localizedText(
                    $configuration['completed_message'] ?? null,
                    $locale,
                    (string) lang('SideboxCountdown.defaultCompletedMessage'),
                ),
                'text' => $this->text(),
            ],
        );
    }

    /** @return array<string, mixed> */
    private function configuration(): array
    {
        $configuration = require __DIR__
            . DIRECTORY_SEPARATOR
            . 'Config'
            . DIRECTORY_SEPARATOR
            . 'Countdown.php';

        return is_array($configuration) ? $configuration : [];
    }

    private function targetTimestamp(mixed $timestamp): int
    {
        if (!is_int($timestamp)) {
            return 0;
        }

        return max(0, min(self::MAX_TARGET_TIMESTAMP, $timestamp));
    }

    private function localizedText(
        mixed $translations,
        string $locale,
        string $fallback,
    ): string {
        if (!is_array($translations)) {
            return $fallback;
        }

        $locale = strtolower(substr($locale, 0, 2));
        foreach ([$locale, 'en'] as $candidate) {
            $value = $translations[$candidate] ?? null;
            if (is_string($value) && trim($value) !== '') {
                return mb_substr(trim($value), 0, self::MAX_MESSAGE_LENGTH);
            }
        }

        return $fallback;
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'notConfigured',
            'days',
            'hours',
            'minutes',
            'seconds',
        ];

        return array_combine(
            $keys,
            array_map(
                static fn (string $key): string => (string) lang(
                    'SideboxCountdown.' . $key,
                ),
                $keys,
            ),
        );
    }

    private function renderer(): SmartyRenderer
    {
        return service('smartyRenderer');
    }
}
