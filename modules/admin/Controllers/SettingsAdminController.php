<?php

namespace Modules\Admin\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Config\Authentication;
use Config\MailSettings;
use Config\Site;
use FusionGen\Assets\CdnUrlPolicy;
use FusionGen\Authentication\RecoveryAccountRepository;
use FusionGen\Email\EmailMessage;
use FusionGen\Settings\AccountExpansionUpdater;
use FusionGen\Settings\LocalSettingsWriter;
use FusionGen\Validation\InstagramUrlPolicy;
use Modules\Admin\Services\AdminPageRenderer;
use Modules\Admin\Services\CaptchaSettingsPolicy;
use Psr\Log\LoggerInterface;
use Throwable;

/** Native CI4 administration for local CMS and SMTP configuration files. */
final class SettingsAdminController extends Controller
{
    private const ITEM_DATA_APIS = [
        'https://www.wowhead.com/',
        'https://www.wowhead.com/classic/',
        'https://www.wowhead.com/tbc/',
        'https://www.wowhead.com/wotlk/',
        'https://www.wowhead.com/cata/',
        'https://www.wowhead.com/mop-classic/',
    ];

    private AdminPageRenderer $renderer;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->renderer = module_service('admin', 'pageRenderer');
    }

    public function index(): string
    {
        return $this->renderIndex();
    }

    public function protectConnections(): ResponseInterface|string
    {
        if (!$this->validateData(['confirm' => $this->request->getPost('confirm')], ['confirm' => 'required|in_list[encrypt]'])) {
            return $this->invalid();
        }
        try {
            (new \FusionGen\Installation\ConnectionConfigurationWriter(APPPATH . 'Config/connections.php'))->protect();
        } catch (Throwable $exception) {
            return $this->failure('connections', $exception);
        }

        return $this->saved('connections');
    }

    public function saveWebsite(): ResponseInterface|string
    {
        $input = $this->input([
            'title',
            'description',
            'server_name',
            'realmlist',
            'keywords',
            'analytics',
            'vote_reminder_image',
            'max_expansion',
            'api_item_data',
            'reminder_interval',
            'vote_reminder',
            'has_smtp',
        ]);
        $rules = [
            'title' => 'required|max_length[255]',
            'description' => 'permit_empty|max_length[1000]',
            'server_name' => 'permit_empty|max_length[255]',
            'realmlist' => 'permit_empty|max_length[255]',
            'keywords' => 'permit_empty|max_length[1000]',
            'analytics' => 'permit_empty|max_length[23]|analyticsMeasurementId',
            'vote_reminder_image' => 'permit_empty|max_length[2048]|internalPublicImage',
            'max_expansion' => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[11]',
            'api_item_data' => 'required|in_list[' . implode(',', self::ITEM_DATA_APIS) . ']',
            'reminder_interval' => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[8760]',
            'vote_reminder' => 'required|in_list[0,1]',
            'has_smtp' => 'required|in_list[0,1]',
        ];
        if (!$this->validateData($input, $rules)) {
            return $this->invalid();
        }

        $site = config(Site::class);
        try {
            if ((int) $input['max_expansion'] !== $site->maxExpansion) {
                $this->accountExpansionUpdater()->update((int) $input['max_expansion']);
            }
            $this->writer()->updateSite([
                'title' => $input['title'],
                'description' => $input['description'],
                'server_name' => $input['server_name'],
                'realmlist' => $input['realmlist'],
                'keywords' => $input['keywords'],
                'analytics' => strtoupper($input['analytics']),
                'vote_reminder_image' => $input['vote_reminder_image'],
                'max_expansion' => (int) $input['max_expansion'],
                'api_item_data' => $input['api_item_data'],
                'reminder_interval' => (int) $input['reminder_interval'] * 3600,
                'vote_reminder' => $input['vote_reminder'] === '1',
                'has_smtp' => $input['has_smtp'] === '1',
            ]);
        } catch (Throwable $exception) {
            return $this->failure('website', $exception);
        }

        return $this->saved('website');
    }

    public function saveMail(): ResponseInterface|string
    {
        $input = $this->input(['use_own_smtp_settings', 'debug', 'sender', 'protocol', 'host', 'username', 'password', 'port', 'crypto'], ['password']);
        $hostRules = $input['use_own_smtp_settings'] === '1' && $input['protocol'] === 'smtp'
            ? 'required|max_length[253]|networkHostname'
            : 'permit_empty|max_length[253]';
        $rules = [
            'use_own_smtp_settings' => 'required|in_list[0,1]',
            'debug' => 'required|in_list[0,1]',
            'sender' => 'permit_empty|valid_email|max_length[254]',
            'protocol' => 'required|in_list[mail,sendmail,smtp]',
            'host' => $hostRules,
            'username' => 'permit_empty|max_length[254]',
            'password' => 'permit_empty|max_length[255]',
            'port' => 'required|integer|greater_than[0]|less_than_equal_to[65535]',
            'crypto' => 'in_list[,tls,ssl]',
        ];
        if (!$this->validateData($input, $rules)) {
            return $this->invalid();
        }

        try {
            $this->writer()->updateMail([
                'use_own_smtp_settings' => $input['use_own_smtp_settings'] === '1',
                'debug' => $input['debug'] === '1',
                'sender' => $input['sender'],
                'protocol' => $input['protocol'],
                'host' => $input['host'],
                'username' => $input['username'],
                'password' => $input['password'],
                'port' => (int) $input['port'],
                'crypto' => $input['crypto'],
            ]);
        } catch (Throwable $exception) {
            return $this->failure('mail', $exception);
        }

        return $this->saved('mail');
    }

    /** Read-only CSRF preflight for an already unlocked, permission-filtered ACP. */
    public function testMailToken(): ResponseInterface
    {
        if (service('identity')->current() === null) {
            return $this->mailTestResponse(403, false, 'smtpTestUnauthorized');
        }

        return $this->response->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setJSON(['status' => 'success', 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    public function testMail(): ResponseInterface
    {
        $principal = service('identity')->current();
        if ($principal === null) {
            return $this->mailTestResponse(403, false, 'smtpTestUnauthorized');
        }
        $value = $this->request->getPost('email');
        $email = is_string($value) ? trim($value) : '';
        if (strlen($email) > 254 || preg_match('/[\r\n\x00]/', $email) === 1 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->mailTestResponse(422, false, 'smtpTestInvalidEmail');
        }

        try {
            if (!config(Site::class)->hasSmtp || config(MailSettings::class)->sender === '') {
                return $this->mailTestResponse(422, false, 'smtpTestNotConfigured');
            }
            if (!service('throttler')->check('admin-smtp-test-' . $principal->accountId, 3, 60)) {
                $this->response->setHeader('Retry-After', '60');
                return $this->mailTestResponse(429, false, 'smtpTestRateLimited');
            }
            $sent = service('fusionMailDispatcher')->sendTest(new EmailMessage(
                $email,
                $this->text('smtpTestSubject'),
                $principal->nickname,
                $this->text('smtpTestBody'),
                1,
                $principal->accountId,
                locale: $this->request->getLocale(),
            ));
        } catch (Throwable) {
            // Never send transport exceptions, credentials or message contents to the client.
            log_message('error', 'ACP test mail failed before delivery could be confirmed.');
            return $this->mailTestResponse(503, false, 'smtpTestFailed');
        }

        return $this->mailTestResponse($sent ? 200 : 503, $sent, $sent ? 'smtpTestSent' : 'smtpTestFailed');
    }

    private function mailTestResponse(int $status, bool $ok, string $key): ResponseInterface
    {
        return $this->response->setStatusCode($status)
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setJSON(['ok' => $ok, 'message' => $this->text($key), 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    private function testMailRecipient(): string
    {
        try {
            $principal = service('identity')->current();
            if ($principal === null) return '';
            $account = (new RecoveryAccountRepository(
                Database::connect('account'), service('realmRegistry'), config(Authentication::class),
            ))->findByUsername($principal->username);

            return $account !== null && $account->id === $principal->accountId ? $account->email : '';
        } catch (Throwable) {
            return '';
        }
    }

    public function savePerformance(): ResponseInterface|string
    {
        $input = $this->input(['cache_enabled', 'disable_visitor_graph', 'minify_css', 'minify_js']);
        if (!$this->validateData($input, [
            'cache_enabled' => 'required|in_list[0,1]',
            'disable_visitor_graph' => 'required|in_list[0,1]',
            'minify_css' => 'required|in_list[0,1]',
            'minify_js' => 'required|in_list[0,1]',
        ])) {
            return $this->invalid();
        }

        try {
            $this->writer()->updateSite([
                'cache_enabled' => $input['cache_enabled'] === '1',
                'disable_visitor_graph' => $input['disable_visitor_graph'] === '1',
                'minify_css' => $input['minify_css'] === '1',
                'minify_js' => $input['minify_js'] === '1',
            ]);
            service('fusionDataCache')->clean();
        } catch (Throwable $exception) {
            return $this->failure('performance', $exception);
        }

        return $this->saved('performance');
    }

    public function saveSocial(): ResponseInterface|string
    {
        $input = $this->input([
            'facebook_url',
            'twitter_url',
            'youtube_url',
            'discord_url',
            'instagram_url',
        ]);
        $rules = [
            'facebook_url' => 'permit_empty|valid_url|max_length[2048]',
            'twitter_url' => 'permit_empty|valid_url|max_length[2048]',
            'youtube_url' => 'permit_empty|valid_url|max_length[2048]',
            'discord_url' => 'permit_empty|valid_url|max_length[2048]',
            'instagram_url' => 'permit_empty|max_length[2048]|instagramProfileUrl',
        ];
        if (!$this->validateData($input, $rules)) {
            return $this->invalid();
        }

        $input['instagram_url'] = InstagramUrlPolicy::normalize($input['instagram_url']) ?? '';

        return $this->updateSite('social', $input);
    }

    public function saveCdn(): ResponseInterface|string
    {
        $input = $this->input(['cdn_enabled', 'cdn_url']);
        $rules = [
            'cdn_enabled' => 'required|in_list[0,1]',
            'cdn_url' => 'required_if[cdn_enabled,1]|max_length[2048]|secureCdnUrl',
        ];
        if (!$this->validateData($input, $rules)) {
            return $this->invalid();
        }

        return $this->updateSite('cdn', [
            'cdn_enabled' => $input['cdn_enabled'] === '1',
            'cdn_url' => CdnUrlPolicy::normalize($input['cdn_url']) ?? '',
        ]);
    }

    public function saveSecurity(): ResponseInterface|string
    {
        $input = $this->input([
            'use_captcha',
            'captcha_provider',
            'captcha_theme',
            'recaptcha_site_key',
            'recaptcha_secret_key',
            'recaptcha_minimum_score',
            'turnstile_site_key',
            'turnstile_secret_key',
            'fusion_captcha_difficulty',
            'fusion_captcha_challenge_ttl',
            'fusion_captcha_token_ttl',
            'fusion_captcha_challenges_per_minute',
            'fusion_captcha_redeems_per_minute',
            'captcha_attempts',
            'block_attempts',
            'block_duration',
        ], ['recaptcha_secret_key', 'turnstile_secret_key']);
        $rules = [
            'use_captcha' => 'required|in_list[0,1]',
            'captcha_provider' => 'required|in_list[fusion_captcha,inbuilt,recaptcha_v2,recaptcha_v3,turnstile]',
            'captcha_theme' => 'required|in_list[auto,light,dark]',
            'recaptcha_site_key' => 'permit_empty|regex_match[/^[A-Za-z0-9_-]{10,255}$/D]',
            'recaptcha_secret_key' => 'permit_empty|regex_match[/^[A-Za-z0-9_-]{10,255}$/D]',
            'recaptcha_minimum_score' => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[100]',
            'turnstile_site_key' => 'permit_empty|regex_match[/^[A-Za-z0-9_-]{10,255}$/D]',
            'turnstile_secret_key' => 'permit_empty|regex_match[/^[A-Za-z0-9_-]{10,255}$/D]',
            'fusion_captcha_difficulty' => 'required|integer|greater_than_equal_to[12]|less_than_equal_to[24]',
            'fusion_captcha_challenge_ttl' => 'required|integer|greater_than_equal_to[30]|less_than_equal_to[600]',
            'fusion_captcha_token_ttl' => 'required|integer|greater_than_equal_to[30]|less_than_equal_to[600]',
            'fusion_captcha_challenges_per_minute' => 'required|integer|greater_than[0]|less_than_equal_to[120]',
            'fusion_captcha_redeems_per_minute' => 'required|integer|greater_than[0]|less_than_equal_to[240]',
            'captcha_attempts' => 'required|integer|greater_than[0]|less_than_equal_to[100]',
            'block_attempts' => 'required|integer|greater_than[0]|less_than_equal_to[100]',
            'block_duration' => 'required|integer|greater_than[0]|less_than_equal_to[10080]',
        ];
        $activeFields = array_fill_keys(CaptchaSettingsPolicy::fields($input['captcha_provider']), true);
        $input = array_intersect_key($input, $activeFields);
        $rules = array_intersect_key($rules, $activeFields);
        if (!$this->validateData($input, $rules)) {
            return $this->invalid();
        }

        $site = config(Site::class);
        $effectiveRecaptchaSecret = ($input['recaptcha_secret_key'] ?? '') !== ''
            ? $input['recaptcha_secret_key']
            : $site->recaptchaSecretKey;
        $effectiveTurnstileSecret = ($input['turnstile_secret_key'] ?? '') !== ''
            ? $input['turnstile_secret_key']
            : $site->turnstileSecretKey;
        if (
            str_starts_with($input['captcha_provider'], 'recaptcha_')
            && ($input['recaptcha_site_key'] === '' || $effectiveRecaptchaSecret === '')
        ) {
            return $this->invalid(['captcha_provider' => $this->text('captchaKeysRequired')]);
        }
        if (
            $input['captcha_provider'] === 'turnstile'
            && ($input['turnstile_site_key'] === '' || $effectiveTurnstileSecret === '')
        ) {
            return $this->invalid(['captcha_provider' => $this->text('captchaKeysRequired')]);
        }

        return $this->updateSite('security', CaptchaSettingsPolicy::values($input));
    }

    public function saveLanguage(): ResponseInterface|string
    {
        $input = $this->input(['default_locale']);
        if (!$this->validateData($input, ['default_locale' => 'required|in_list[en,fr,es,ro,de]'])) {
            return $this->invalid();
        }

        return $this->updateSite('language', $input);
    }

    public function saveMaintenance(): ResponseInterface|string
    {
        $input = $this->input(['maintenance_enabled', 'maintenance_headline', 'maintenance_headline_size', 'maintenance_text']);
        if (!$this->validateData($input, [
            'maintenance_enabled' => 'required|in_list[0,1]',
            'maintenance_headline' => 'required|max_length[120]',
            'maintenance_headline_size' => 'required|integer|greater_than_equal_to[20]|less_than_equal_to[120]',
            'maintenance_text' => 'required|max_length[5000]',
        ])) {
            return $this->invalid();
        }

        return $this->updateSite('maintenance', [
            'maintenance_enabled' => $input['maintenance_enabled'] === '1',
            'maintenance_headline' => $input['maintenance_headline'],
            'maintenance_headline_size' => (int) $input['maintenance_headline_size'],
            'maintenance_text' => $input['maintenance_text'],
        ]);
    }

    public function saveSlider(): ResponseInterface|string
    {
        $input = $this->input(['slider_enabled', 'slider_interval']);
        if (!$this->validateData($input, [
            'slider_enabled' => 'required|in_list[0,1]',
            'slider_interval' => 'required|integer|greater_than_equal_to[1000]|less_than_equal_to[120000]',
        ])) {
            return $this->invalid();
        }

        return $this->updateSite('slider', [
            'slider_enabled' => $input['slider_enabled'] === '1',
            'slider_interval' => (int) $input['slider_interval'],
        ]);
    }

    public function saveAppearance(): ResponseInterface|string
    {
        $input = $this->input([
            'default_locale',
            'maintenance_enabled',
            'maintenance_headline',
            'maintenance_headline_size',
            'maintenance_text',
            'slider_enabled',
            'slider_interval',
        ]);
        $rules = [
            'default_locale' => 'required|in_list[en,fr,es,ro,de]',
            'maintenance_enabled' => 'required|in_list[0,1]',
            'maintenance_headline' => 'required|max_length[120]',
            'maintenance_headline_size' => 'required|integer|greater_than_equal_to[20]|less_than_equal_to[120]',
            'maintenance_text' => 'required|max_length[5000]',
            'slider_enabled' => 'required|in_list[0,1]',
            'slider_interval' => 'required|integer|greater_than_equal_to[1000]|less_than_equal_to[120000]',
        ];
        if (!$this->validateData($input, $rules)) {
            return $this->invalid();
        }

        return $this->updateSite('appearance', [
            'default_locale' => $input['default_locale'],
            'maintenance_enabled' => $input['maintenance_enabled'] === '1',
            'maintenance_headline' => $input['maintenance_headline'],
            'maintenance_headline_size' => (int) $input['maintenance_headline_size'],
            'maintenance_text' => $input['maintenance_text'],
            'slider_enabled' => $input['slider_enabled'] === '1',
            'slider_interval' => (int) $input['slider_interval'],
        ]);
    }

    /** @param list<string> $fields
     *  @param list<string> $secrets
     *  @return array<string, string>
     */
    private function input(array $fields, array $secrets = []): array
    {
        $input = [];
        foreach ($fields as $field) {
            $value = (string) $this->request->getPost($field);
            $input[$field] = in_array($field, $secrets, true) ? $value : trim($value);
        }

        return $input;
    }

    /** @param array<string, bool|int|string> $values */
    private function updateSite(string $section, array $values): ResponseInterface|string
    {
        try {
            $this->writer()->updateSite($values);
        } catch (Throwable $exception) {
            return $this->failure($section, $exception);
        }

        return $this->saved($section);
    }

    private function saved(string $section): ResponseInterface
    {
        service('session')->setFlashdata('settings_message', $this->text($section . 'Saved'));

        return $this->response->redirect(
            site_url('admin/settings') . '#settings-' . rawurlencode($section),
        );
    }

    /** @param array<string, string> $errors */
    private function invalid(array $errors = []): ResponseInterface|string
    {
        return $this->response->setStatusCode(422)->setBody($this->renderIndex(
            $errors !== [] ? $errors : $this->validator->getErrors(),
        ));
    }

    private function failure(string $section, Throwable $exception): ResponseInterface|string
    {
        log_message('error', 'Admin {section} settings save failed: {message}', ['section' => $section, 'message' => $exception->getMessage()]);

        return $this->response->setStatusCode(500)->setBody($this->renderIndex(['settings' => $this->text($section . 'SaveFailed')]));
    }

    /** @param array<string, string> $errors */
    private function renderIndex(array $errors = []): string
    {
        $site = config(Site::class);
        $mail = config(MailSettings::class);
        $settings = [
            'site' => [
                'title' => $site->title,
                'description' => $site->description,
                'serverName' => $site->serverName,
                'realmlist' => $site->realmlist,
                'keywords' => $site->keywords,
                'analytics' => $site->analytics,
                'voteReminderImage' => $site->voteReminderImage,
                'maxExpansion' => $site->maxExpansion,
                'itemDataApi' => $site->itemDataApi,
                'reminderIntervalHours' => (int) floor($site->reminderInterval / 3600),
                'voteReminder' => $site->voteReminder,
                'hasSmtp' => $site->hasSmtp,
                'cacheEnabled' => $site->cacheEnabled,
                'minifyCss' => $site->minifyCss,
                'minifyJs' => $site->minifyJs,
                'disableVisitorGraph' => $site->disableVisitorGraph,
                'cdnEnabled' => $site->cdnEnabled,
                'cdnUrl' => $site->cdnUrl,
                'facebookUrl' => $site->facebookUrl,
                'twitterUrl' => $site->twitterUrl,
                'youtubeUrl' => $site->youtubeUrl,
                'discordUrl' => $site->discordUrl,
                'instagramUrl' => $site->instagramUrl,
                'useCaptcha' => $site->useCaptcha,
                'captchaProvider' => $site->captchaProvider,
                'captchaTheme' => $site->captchaTheme,
                'recaptchaSiteKey' => $site->recaptchaSiteKey,
                'hasRecaptchaSecret' => $site->recaptchaSecretKey !== '',
                'recaptchaMinimumScore' => $site->recaptchaMinimumScore,
                'turnstileSiteKey' => $site->turnstileSiteKey,
                'hasTurnstileSecret' => $site->turnstileSecretKey !== '',
                'fusionCaptchaDifficulty' => $site->fusionCaptchaDifficulty,
                'fusionCaptchaChallengeTtl' => $site->fusionCaptchaChallengeTtl,
                'fusionCaptchaTokenTtl' => $site->fusionCaptchaTokenTtl,
                'fusionCaptchaChallengesPerMinute' => $site->fusionCaptchaChallengesPerMinute,
                'fusionCaptchaRedeemsPerMinute' => $site->fusionCaptchaRedeemsPerMinute,
                'captchaAttempts' => $site->captchaAttempts,
                'blockAttempts' => $site->blockAttempts,
                'blockDuration' => $site->blockDuration,
                'defaultLocale' => $site->defaultLocale,
                'maintenanceEnabled' => $site->maintenanceEnabled,
                'maintenanceHeadline' => $site->maintenanceHeadline,
                'maintenanceHeadlineSize' => $site->maintenanceHeadlineSize,
                'maintenanceText' => $site->maintenanceText,
                'sliderEnabled' => $site->sliderEnabled,
                'sliderInterval' => $site->sliderInterval,
            ],
            'mail' => [
                'useOwnSmtpSettings' => $mail->useOwnSmtpSettings,
                'debug' => $mail->debug,
                'sender' => $mail->sender,
                'protocol' => $mail->protocol,
                'host' => $mail->host,
                'username' => $mail->username,
                'port' => $mail->port,
                'crypto' => $mail->crypto,
            ],
        ];
        $message = (string) service('session')->getFlashdata('settings_message');

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'settings_index.tpl', [
            'settings' => $settings,
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'message' => $message,
            'hasMessage' => $message !== '',
            'websiteAction' => site_url('admin/settings/website'),
            'mailAction' => site_url('admin/settings/mail'),
            'performanceAction' => site_url('admin/settings/performance'),
            'socialAction' => site_url('admin/settings/social'),
            'cdnAction' => site_url('admin/settings/cdn'),
            'securityAction' => site_url('admin/settings/security'),
            'appearanceAction' => site_url('admin/settings/appearance'),
            'languageAction' => site_url('admin/settings/language'),
            'maintenanceAction' => site_url('admin/settings/maintenance'),
            'sliderAction' => site_url('admin/settings/slider'),
            'mailDebugLogsUrl' => site_url('admin/logs'),
            'mailTestAction' => site_url('admin/settings/mail/test'),
            'mailTestTokenUrl' => site_url('admin/settings/mail/test/token'),
            'mailTestRecipient' => $this->testMailRecipient(),
            'connectionsAction' => site_url('admin/settings/connections/protect'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'locale' => $this->request->getLocale(),
        ], title: $this->text('settingsTitle'), locale: $this->request->getLocale());
    }

    private function writer(): LocalSettingsWriter
    {
        return new LocalSettingsWriter(
            APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'fusion.php',
            APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'mail.php',
            $this->siteConfiguration(),
            $this->mailConfiguration(),
        );
    }

    /** @return array<string, bool|int|string> */
    private function siteConfiguration(): array
    {
        $site = config(Site::class);

        return [
            'title' => $site->title,
            'description' => $site->description,
            'server_name' => $site->serverName,
            'realmlist' => $site->realmlist,
            'keywords' => $site->keywords,
            'analytics' => $site->analytics,
            'vote_reminder_image' => $site->voteReminderImage,
            'max_expansion' => $site->maxExpansion,
            'api_item_data' => $site->itemDataApi,
            'reminder_interval' => $site->reminderInterval,
            'vote_reminder' => $site->voteReminder,
            'has_smtp' => $site->hasSmtp,
            'cache_enabled' => $site->cacheEnabled,
            'minify_css' => $site->minifyCss,
            'minify_js' => $site->minifyJs,
            'disable_visitor_graph' => $site->disableVisitorGraph,
            'cdn_enabled' => $site->cdnEnabled,
            'cdn_url' => $site->cdnUrl,
            'facebook_url' => $site->facebookUrl,
            'twitter_url' => $site->twitterUrl,
            'youtube_url' => $site->youtubeUrl,
            'discord_url' => $site->discordUrl,
            'instagram_url' => $site->instagramUrl,
            'use_captcha' => $site->useCaptcha,
            'captcha_provider' => $site->captchaProvider,
            'captcha_theme' => $site->captchaTheme,
            'recaptcha_site_key' => $site->recaptchaSiteKey,
            'recaptcha_secret_key' => $site->recaptchaSecretKey,
            'recaptcha_minimum_score' => $site->recaptchaMinimumScore,
            'turnstile_site_key' => $site->turnstileSiteKey,
            'turnstile_secret_key' => $site->turnstileSecretKey,
            'fusion_captcha_difficulty' => $site->fusionCaptchaDifficulty,
            'fusion_captcha_challenge_ttl' => $site->fusionCaptchaChallengeTtl,
            'fusion_captcha_token_ttl' => $site->fusionCaptchaTokenTtl,
            'fusion_captcha_challenges_per_minute' => $site->fusionCaptchaChallengesPerMinute,
            'fusion_captcha_redeems_per_minute' => $site->fusionCaptchaRedeemsPerMinute,
            'captcha_attempts' => $site->captchaAttempts,
            'block_attempts' => $site->blockAttempts,
            'block_duration' => $site->blockDuration,
            'default_locale' => $site->defaultLocale,
            'maintenance_enabled' => $site->maintenanceEnabled,
            'maintenance_headline' => $site->maintenanceHeadline,
            'maintenance_headline_size' => $site->maintenanceHeadlineSize,
            'maintenance_text' => $site->maintenanceText,
            'slider_enabled' => $site->sliderEnabled,
            'slider_interval' => $site->sliderInterval,
            'frontend_theme' => $site->frontendTheme,
            'admin_theme' => $site->adminTheme,
        ];
    }

    /** @return array<string, bool|int|string> */
    private function mailConfiguration(): array
    {
        $mail = config(MailSettings::class);

        return [
            'use_own_smtp_settings' => $mail->useOwnSmtpSettings,
            'debug' => $mail->debug,
            'sender' => $mail->sender,
            'protocol' => $mail->protocol,
            'host' => $mail->host,
            'username' => $mail->username,
            'password' => $mail->password,
            'port' => $mail->port,
            'crypto' => $mail->crypto,
        ];
    }

    private function accountExpansionUpdater(): AccountExpansionUpdater
    {
        return new AccountExpansionUpdater(Database::connect('account'), service('realmRegistry'));
    }

    private function text(string $key): string
    {
        return (string) lang('Admin.' . $key);
    }
}
