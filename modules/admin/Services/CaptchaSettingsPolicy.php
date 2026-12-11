<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

/** Limits validation and writes to the selected provider, preserving all others. */
final class CaptchaSettingsPolicy
{
    /** @return list<string> */
    public static function fields(string $provider): array
    {
        $specific = match ($provider) {
            'fusion_captcha' => ['captcha_theme', 'fusion_captcha_difficulty', 'fusion_captcha_challenge_ttl',
                'fusion_captcha_token_ttl', 'fusion_captcha_challenges_per_minute', 'fusion_captcha_redeems_per_minute'],
            'recaptcha_v2' => ['captcha_theme', 'recaptcha_site_key', 'recaptcha_secret_key'],
            'recaptcha_v3' => ['recaptcha_site_key', 'recaptcha_secret_key', 'recaptcha_minimum_score'],
            'turnstile' => ['captcha_theme', 'turnstile_site_key', 'turnstile_secret_key'],
            default => [],
        };

        return ['use_captcha', 'captcha_provider', 'captcha_attempts', 'block_attempts', 'block_duration', ...$specific];
    }

    /** @param array<string, string> $input
     *  @return array<string, bool|int|string>
     */
    public static function values(array $input): array
    {
        $values = [];
        foreach (self::fields($input['captcha_provider'] ?? '') as $field) {
            if (!array_key_exists($field, $input)) {
                continue;
            }
            $values[$field] = match (true) {
                $field === 'use_captcha' => $input[$field] === '1',
                in_array($field, ['captcha_attempts', 'block_attempts', 'block_duration', 'recaptcha_minimum_score'], true)
                    || str_starts_with($field, 'fusion_captcha_') => (int) $input[$field],
                default => $input[$field],
            };
        }

        return $values;
    }
}
