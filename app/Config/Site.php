<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use FusionGen\Assets\CdnUrlPolicy;
use FusionGen\Validation\InstagramUrlPolicy;
use RuntimeException;

/** General CMS settings stored separately from database and realm credentials. */
class Site extends BaseConfig
{
    public string $title = 'FusionGEN';
    public string $description = '';
    public string $serverName = '';
    public string $realmlist = '';
    public string $keywords = '';
    public string $analytics = '';
    public string $voteReminderImage = '';
    public int $maxExpansion = 0;
    public string $itemDataApi = 'https://www.wowhead.com/';
    public int $reminderInterval = 43200;
    public bool $voteReminder = false;
    public bool $hasSmtp = false;
    public bool $cacheEnabled = true;
    public bool $minifyCss = false;
    public bool $minifyJs = false;
    public bool $disableVisitorGraph = false;
    public bool $cdnEnabled = false;
    public string $cdnUrl = '';
    public string $facebookUrl = '';
    public string $twitterUrl = '';
    public string $youtubeUrl = '';
    public string $discordUrl = '';
    public string $instagramUrl = '';
    public bool $useCaptcha = true;
    public string $captchaProvider = 'fusion_captcha';
    public string $captchaTheme = 'auto';
    public string $recaptchaSiteKey = '';
    public string $recaptchaSecretKey = '';
    public int $recaptchaMinimumScore = 50;
    public string $turnstileSiteKey = '';
    public string $turnstileSecretKey = '';
    public int $fusionCaptchaDifficulty = 18;
    public int $fusionCaptchaChallengeTtl = 300;
    public int $fusionCaptchaTokenTtl = 600;
    public int $fusionCaptchaChallengesPerMinute = 15;
    public int $fusionCaptchaRedeemsPerMinute = 30;
    public int $captchaAttempts = 3;
    public int $blockAttempts = 5;
    public int $blockDuration = 15;
    public string $defaultLocale = 'en';
    public bool $maintenanceEnabled = false;
    public string $maintenanceHeadline = 'Maintenance';
    public int $maintenanceHeadlineSize = 56;
    public string $maintenanceText = 'The website is currently unavailable for maintenance.';
    public bool $sliderEnabled = true;
    public int $sliderInterval = 5000;
    public string $frontendTheme = '';
    public string $adminTheme = '';

    public function __construct()
    {
        parent::__construct();
        $path = APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'fusion.php';
        if (!is_file($path)) {
            return;
        }

        $site = require $path;
        if (!is_array($site) || !is_string($site['title'] ?? null) || !is_string($site['description'] ?? null) || trim($site['title']) === '') {
            throw new RuntimeException('fusion.php is invalid.');
        }

        $this->title = $site['title'];
        $this->description = $site['description'];
        $this->serverName = $this->string($site, 'server_name', $this->serverName);
        $this->realmlist = $this->string($site, 'realmlist', $this->realmlist);
        $this->keywords = $this->string($site, 'keywords', $this->keywords);
        $this->analytics = $this->validatedAnalytics($site);
        $this->voteReminderImage = $this->string($site, 'vote_reminder_image', $this->voteReminderImage);
        $this->maxExpansion = $this->integer($site, 'max_expansion', $this->maxExpansion, 0, 11);
        $this->itemDataApi = $this->validatedItemDataApi($site);
        $this->reminderInterval = $this->integer($site, 'reminder_interval', $this->reminderInterval, 60, 31536000);
        $this->voteReminder = $this->boolean($site, 'vote_reminder', $this->voteReminder);
        $this->hasSmtp = $this->boolean($site, 'has_smtp', $this->hasSmtp);
        $this->cacheEnabled = $this->boolean($site, 'cache_enabled', $this->cacheEnabled);
        $this->minifyCss = $this->boolean($site, 'minify_css', $this->minifyCss);
        $this->minifyJs = $this->boolean($site, 'minify_js', $this->minifyJs);
        $this->disableVisitorGraph = $this->boolean($site, 'disable_visitor_graph', $this->disableVisitorGraph);
        $this->cdnEnabled = $this->boolean($site, 'cdn_enabled', $this->cdnEnabled);
        $this->cdnUrl = $this->validatedCdnUrl($site);
        if ($this->cdnEnabled && $this->cdnUrl === '') {
            throw new RuntimeException('fusion.php requires cdn_url when cdn_enabled is true.');
        }
        $this->facebookUrl = $this->string($site, 'facebook_url', $this->facebookUrl);
        $this->twitterUrl = $this->string($site, 'twitter_url', $this->twitterUrl);
        $this->youtubeUrl = $this->string($site, 'youtube_url', $this->youtubeUrl);
        $this->discordUrl = $this->string($site, 'discord_url', $this->discordUrl);
        $this->instagramUrl = $this->validatedInstagramUrl($site);
        $this->useCaptcha = $this->boolean($site, 'use_captcha', $this->useCaptcha);
        $this->captchaProvider = $this->choice(
            $site,
            'captcha_provider',
            $this->captchaProvider,
            ['fusion_captcha', 'inbuilt', 'recaptcha_v2', 'recaptcha_v3', 'turnstile'],
        );
        $this->captchaTheme = $this->choice(
            $site,
            'captcha_theme',
            $this->captchaTheme,
            ['auto', 'light', 'dark'],
        );
        $this->recaptchaSiteKey = $this->credential($site, 'recaptcha_site_key');
        $this->recaptchaSecretKey = $this->credential($site, 'recaptcha_secret_key');
        $this->recaptchaMinimumScore = $this->integer(
            $site,
            'recaptcha_minimum_score',
            $this->recaptchaMinimumScore,
            1,
            100,
        );
        $this->turnstileSiteKey = $this->credential($site, 'turnstile_site_key');
        $this->turnstileSecretKey = $this->credential($site, 'turnstile_secret_key');
        $this->fusionCaptchaDifficulty = $this->integer(
            $site,
            'fusion_captcha_difficulty',
            $this->fusionCaptchaDifficulty,
            12,
            24,
        );
        $this->fusionCaptchaChallengeTtl = $this->integer(
            $site,
            'fusion_captcha_challenge_ttl',
            $this->fusionCaptchaChallengeTtl,
            30,
            600,
        );
        $this->fusionCaptchaTokenTtl = $this->integer(
            $site,
            'fusion_captcha_token_ttl',
            $this->fusionCaptchaTokenTtl,
            30,
            600,
        );
        $this->fusionCaptchaChallengesPerMinute = $this->integer(
            $site,
            'fusion_captcha_challenges_per_minute',
            $this->fusionCaptchaChallengesPerMinute,
            1,
            120,
        );
        $this->fusionCaptchaRedeemsPerMinute = $this->integer(
            $site,
            'fusion_captcha_redeems_per_minute',
            $this->fusionCaptchaRedeemsPerMinute,
            1,
            240,
        );
        $this->captchaAttempts = $this->integer($site, 'captcha_attempts', $this->captchaAttempts, 1, 100);
        $this->blockAttempts = $this->integer($site, 'block_attempts', $this->blockAttempts, 1, 100);
        $this->blockDuration = $this->integer($site, 'block_duration', $this->blockDuration, 1, 10080);
        $this->defaultLocale = $this->locale($site, 'default_locale', $this->defaultLocale);
        $this->maintenanceEnabled = $this->boolean($site, 'maintenance_enabled', $this->maintenanceEnabled);
        $this->maintenanceHeadline = $this->string($site, 'maintenance_headline', $this->maintenanceHeadline);
        $this->maintenanceHeadlineSize = $this->integer($site, 'maintenance_headline_size', $this->maintenanceHeadlineSize, 20, 120);
        $this->maintenanceText = $this->string($site, 'maintenance_text', $this->maintenanceText);
        $this->sliderEnabled = $this->boolean($site, 'slider_enabled', $this->sliderEnabled);
        $this->sliderInterval = $this->integer($site, 'slider_interval', $this->sliderInterval, 1000, 120000);
        $this->frontendTheme = $this->themeSlug($site, 'frontend_theme');
        $this->adminTheme = $this->themeSlug($site, 'admin_theme');
    }

    /** @param array<string, mixed> $values */
    private function string(array $values, string $key, string $default): string
    {
        $value = $values[$key] ?? $default;
        if (!is_string($value)) {
            throw new RuntimeException('fusion.php contains an invalid ' . $key . ' value.');
        }

        return $value;
    }

    /** @param array<string, mixed> $values */
    private function boolean(array $values, string $key, bool $default): bool
    {
        $value = $values[$key] ?? $default;
        if (!is_bool($value)) {
            throw new RuntimeException('fusion.php contains an invalid ' . $key . ' value.');
        }

        return $value;
    }

    /** @param array<string, mixed> $values */
    private function integer(array $values, string $key, int $default, int $minimum, int $maximum): int
    {
        $value = $values[$key] ?? $default;
        if (!is_int($value) || $value < $minimum || $value > $maximum) {
            throw new RuntimeException('fusion.php contains an invalid ' . $key . ' value.');
        }

        return $value;
    }

    /** @param array<string, mixed> $values */
    private function validatedItemDataApi(array $values): string
    {
        $value = $this->string($values, 'api_item_data', $this->itemDataApi);
        if (
            preg_match(
                '#^https://www\.wowhead\.com/(?:classic/|tbc/|wotlk/|cata/|mop-classic/)?$#i',
                $value,
            ) !== 1
        ) {
            throw new RuntimeException('fusion.php contains an invalid api_item_data value.');
        }

        return $value;
    }

    /** @param array<string, mixed> $values */
    private function validatedAnalytics(array $values): string
    {
        $value = strtoupper(trim($this->string($values, 'analytics', $this->analytics)));
        if ($value !== '' && preg_match('/^G-[A-Z0-9]{6,20}$/D', $value) !== 1) {
            throw new RuntimeException('fusion.php contains an invalid analytics value.');
        }

        return $value;
    }

    /** @param array<string, mixed> $values */
    private function validatedCdnUrl(array $values): string
    {
        $value = $this->string($values, 'cdn_url', $this->cdnUrl);
        $normalized = CdnUrlPolicy::normalize($value);
        if ($normalized === null) {
            if (!$this->cdnEnabled) {
                return '';
            }

            throw new RuntimeException('fusion.php contains an invalid cdn_url value.');
        }

        return $normalized;
    }

    /** @param array<string, mixed> $values */
    private function validatedInstagramUrl(array $values): string
    {
        $value = $this->string($values, 'instagram_url', $this->instagramUrl);
        $normalized = InstagramUrlPolicy::normalize($value);
        if ($normalized === null) {
            throw new RuntimeException('fusion.php contains an invalid instagram_url value.');
        }

        return $normalized;
    }

    /** @param array<string, mixed> $values */
    private function locale(array $values, string $key, string $default): string
    {
        $locale = $this->string($values, $key, $default);
        if (!in_array($locale, ['en', 'fr', 'es', 'ro', 'de'], true)) {
            throw new RuntimeException('fusion.php contains an invalid ' . $key . ' value.');
        }

        return $locale;
    }

    /** @param array<string, mixed> $values @param list<string> $allowed */
    private function choice(array $values, string $key, string $default, array $allowed): string
    {
        $value = $this->string($values, $key, $default);
        if (!in_array($value, $allowed, true)) {
            throw new RuntimeException('fusion.php contains an invalid ' . $key . ' value.');
        }

        return $value;
    }

    /** @param array<string, mixed> $values */
    private function credential(array $values, string $key): string
    {
        $value = trim($this->string($values, $key, ''));
        if ($value !== '' && preg_match('/^[A-Za-z0-9_-]{10,255}$/D', $value) !== 1) {
            throw new RuntimeException('fusion.php contains an invalid ' . $key . ' value.');
        }

        return $value;
    }

    /** @param array<string, mixed> $values */
    private function themeSlug(array $values, string $key): string
    {
        $value = trim($this->string($values, $key, ''));
        if ($value !== '' && preg_match('/^[a-z][a-z0-9_-]*$/D', $value) !== 1) {
            throw new RuntimeException('fusion.php contains an invalid ' . $key . ' value.');
        }

        return $value;
    }

    public function activeCaptchaProvider(): string
    {
        if (
            in_array($this->captchaProvider, ['recaptcha_v2', 'recaptcha_v3'], true)
            && $this->recaptchaSiteKey !== ''
            && $this->recaptchaSecretKey !== ''
        ) {
            return $this->captchaProvider;
        }
        if (
            $this->captchaProvider === 'turnstile'
            && $this->turnstileSiteKey !== ''
            && $this->turnstileSecretKey !== ''
        ) {
            return 'turnstile';
        }
        if ($this->captchaProvider === 'fusion_captcha') {
            return 'fusion_captcha';
        }

        return 'inbuilt';
    }
}
