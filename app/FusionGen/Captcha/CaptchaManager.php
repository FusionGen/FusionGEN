<?php

declare(strict_types=1);

namespace FusionGen\Captcha;

use Config\Site;

/** Selects, presents and verifies the configured human-verification provider. */
final class CaptchaManager
{
    public const INBUILT = 'inbuilt';
    public const FUSION = 'fusion_captcha';
    public const RECAPTCHA_V2 = 'recaptcha_v2';
    public const RECAPTCHA_V3 = 'recaptcha_v3';
    public const TURNSTILE = 'turnstile';

    public const SITEVERIFY_ENDPOINTS = [
        'https://www.google.com/recaptcha/api/siteverify',
        'https://challenges.cloudflare.com/turnstile/v0/siteverify',
    ];

    public function __construct(
        private readonly Site $site,
        private readonly CaptchaSiteverifyClient $client,
        private readonly ?FusionCaptchaChallenge $fusionCaptcha = null,
    ) {
    }

    public function provider(): string
    {
        return $this->site->activeCaptchaProvider();
    }

    /**
     * @return array{
     *     required: bool,
     *     provider: string,
     *     siteKey: string,
     *     theme: string,
     *     locale: string,
     *     action: string,
     *     challengeUrl: string,
     *     redeemUrl: string,
     *     clientUrl: string,
     *     workerUrl: string,
     *     text: array<string, string>
     * }
     */
    public function presentation(bool $required, string $locale, string $action): array
    {
        $provider = $required ? $this->provider() : '';

        return [
            'required' => $required,
            'provider' => $provider,
            'siteKey' => $this->siteKey($provider),
            'theme' => str_starts_with($provider, 'recaptcha_') && $this->site->captchaTheme === 'auto'
                ? 'light'
                : $this->site->captchaTheme,
            'locale' => in_array($locale, ['en', 'fr', 'es', 'ro', 'de'], true) ? $locale : 'en',
            'action' => $this->action($action),
            'challengeUrl' => site_url('captcha/fusion/challenge'),
            'redeemUrl' => site_url('captcha/fusion/redeem'),
            'clientUrl' => $this->coreAssetUrl('fusion-captcha.js'),
            'workerUrl' => $this->coreAssetUrl('fusion-captcha-worker.js'),
            'text' => [
                'working' => (string) lang('Captcha.working'),
                'ready' => (string) lang('Captcha.ready'),
                'failed' => (string) lang('Captcha.failed'),
                'retry' => (string) lang('Captcha.retry'),
            ],
        ];
    }

    public function responseField(): string
    {
        if ($this->provider() === self::FUSION) {
            return 'fusion-captcha-response';
        }

        return $this->provider() === self::TURNSTILE
            ? 'cf-turnstile-response'
            : 'g-recaptcha-response';
    }

    public function verifyFusion(
        string $token,
        string $ipAddress,
        string $userAgent,
        string $action,
    ): bool {
        return $this->provider() === self::FUSION
            && $this->fusionCaptcha !== null
            && $this->fusionCaptcha->verify(
                $token,
                $this->action($action),
                $ipAddress,
                $userAgent,
            );
    }

    public function verifyRemote(
        string $token,
        string $ipAddress,
        string $action,
        string $hostname,
    ): bool {
        $provider = $this->provider();
        if (
            in_array($provider, [self::INBUILT, self::FUSION], true)
            || $token === ''
            || strlen($token) > 2048
            || filter_var($ipAddress, FILTER_VALIDATE_IP) === false
        ) {
            return false;
        }

        $hostname = strtolower(rtrim($hostname, '.'));
        if ($hostname === '' || strlen($hostname) > 253) {
            return false;
        }

        $payload = [
            'secret' => $this->secretKey($provider),
            'response' => $token,
            'remoteip' => $ipAddress,
        ];
        $endpoint = self::SITEVERIFY_ENDPOINTS[0];
        if ($provider === self::TURNSTILE) {
            $endpoint = self::SITEVERIFY_ENDPOINTS[1];
            $payload['idempotency_key'] = $this->uuid();
        }

        $result = $this->client->verify($endpoint, $payload);
        if (
            ($result['success'] ?? false) !== true
            || !is_string($result['hostname'] ?? null)
            || !hash_equals($hostname, strtolower(rtrim($result['hostname'], '.')))
        ) {
            return false;
        }

        $action = $this->action($action);
        if ($provider === self::TURNSTILE) {
            return is_string($result['action'] ?? null)
                && hash_equals($action, $result['action']);
        }
        if ($provider === self::RECAPTCHA_V3) {
            return is_string($result['action'] ?? null)
                && hash_equals($action, $result['action'])
                && is_numeric($result['score'] ?? null)
                && (float) $result['score'] >= $this->site->recaptchaMinimumScore / 100;
        }

        return true;
    }

    private function siteKey(string $provider): string
    {
        return $provider === self::TURNSTILE
            ? $this->site->turnstileSiteKey
            : (!in_array($provider, [self::INBUILT, self::FUSION], true)
                ? $this->site->recaptchaSiteKey
                : '');
    }

    private function secretKey(string $provider): string
    {
        return $provider === self::TURNSTILE
            ? $this->site->turnstileSecretKey
            : $this->site->recaptchaSecretKey;
    }

    private function action(string $action): string
    {
        return preg_match('/^[a-z][a-z0-9_]{1,31}$/D', $action) === 1
            ? $action
            : 'submit';
    }

    private function coreAssetUrl(string $file): string
    {
        $path = FCPATH . 'assets/fusiongen/js/' . $file;
        $version = is_file($path) ? (string) filemtime($path) : '1';

        return base_url('assets/fusiongen/js/' . $file)
            . '?v='
            . rawurlencode($version);
    }

    private function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);

        return substr($hex, 0, 8)
            . '-'
            . substr($hex, 8, 4)
            . '-'
            . substr($hex, 12, 4)
            . '-'
            . substr($hex, 16, 4)
            . '-'
            . substr($hex, 20);
    }
}
