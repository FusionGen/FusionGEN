<?php

declare(strict_types=1);

use FusionGen\Rendering\SmartyRenderer;
use Modules\Ucp\Infrastructure\UcpConfiguration;

require __DIR__ . '/../vendor/autoload.php';
defined('WRITEPATH') || define('WRITEPATH', sys_get_temp_dir() . DIRECTORY_SEPARATOR);
require __DIR__ . '/../modules/ucp/Infrastructure/UcpConfiguration.php';

$root = dirname(__DIR__);
$module = $root . '/modules/ucp';
$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$services = (string) file_get_contents($module . '/Config/Services.php');
$pageRenderer = (string) file_get_contents($module . '/Services/UcpPageRenderer.php');
$accountRepository = (string) file_get_contents(
    $module . '/Infrastructure/UcpAccountRepository.php',
);
$characterReader = (string) file_get_contents(
    $module . '/Infrastructure/UcpCharacterReader.php',
);
$avatarRepository = (string) file_get_contents(
    $module . '/Infrastructure/AvatarRepository.php',
);
$settingsController = (string) file_get_contents(
    $module . '/Controllers/SettingsController.php',
);
$avatarController = (string) file_get_contents(
    $module . '/Controllers/AvatarController.php',
);
$expansionController = (string) file_get_contents(
    $module . '/Controllers/ExpansionController.php',
);
$ucpService = (string) file_get_contents(
    $module . '/Services/UcpService.php',
);
$ucpStyles = (string) file_get_contents($module . '/Assets/css/ucp.css');
$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-08-11-000011_NormalizeUcpAcl.php',
);
$configurationFields = require $module . '/Config/Configuration.php';

foreach (['styles: $styles', 'scripts: $script ?? []', "syncEnabled('ucp')"] as $asset) {
    if (!str_contains($pageRenderer, $asset)) {
        throw new RuntimeException('UCP page asset integration is missing: ' . $asset);
    }
}

foreach ([
    '--ucp-panel',
    '.ucp-navigation a.active',
    '.ucp-account-grid',
    '.ucp-table-scroll tbody tr:hover',
    '.ucp-totp-qr img',
] as $selector) {
    if (!str_contains($ucpStyles, $selector)) {
        throw new RuntimeException('UCP visual styling is incomplete: ' . $selector);
    }
}

if (is_dir($root . '/application/modules/ucp')) {
    $legacyFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
        $root . '/application/modules/ucp',
        FilesystemIterator::SKIP_DOTS,
    ));
    foreach ($legacyFiles as $legacyFile) {
        if ($legacyFile->isFile()) {
            throw new RuntimeException('The migrated UCP retains CI3 files.');
        }
    }
}

foreach ([
    'view' => true,
    'update_account' => true,
    'change_expansion' => true,
    'use_staff_avatars' => false,
    'manage_menu' => false,
] as $permission => $default) {
    if (($manifest['permissions'][$permission]['default'] ?? null) !== $default) {
        throw new RuntimeException('UCP permission is missing: ' . $permission);
    }
}
if (isset($manifest['roles'])) {
    throw new RuntimeException('UCP manifest must use group permissions without roles.');
}
foreach ([
    'show_language_chooser',
    'security_email_notifications',
    'suspicious_attempt_notification_cooldown',
] as $field) {
    if (!isset($configurationFields[$field])) {
        throw new RuntimeException('UCP configuration is missing: ' . $field);
    }
}
if (isset($manifest['configuration'])) {
    throw new RuntimeException('UCP manifest must not contain module configuration.');
}
if (isset($manifest['routeProvider'], $manifest['namespace'])) {
    throw new RuntimeException('UCP must use convention discovery.');
}

foreach ([
    '\'ucp\'',
    '\'ucp/settings\'',
    '\'ucp/settings/profile\'',
    '\'ucp/settings/password\'',
    '\'ucp/security/totp-qr\'',
    '\'ucp/avatar\'',
    '\'ucp/expansion\'',
    'permission:ucp.view',
    'permission:ucp.update_account',
    'permission:ucp.change_expansion',
] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('UCP route contract is missing: ' . $expected);
    }
}

foreach ([
    'validateData(',
    'isAJAX()',
    'csrf_token()',
    'csrf_hash()',
    'updateProfile(',
    'changePassword(',
    'service(\'loginRateLimiter\')',
    'secondsBlocked(',
    'recordFailure(',
    'setHeader(\'Retry-After\'',
    '\'auth.message\'',
] as $expected) {
    if (!str_contains($settingsController, $expected)) {
        throw new RuntimeException(
            'UCP settings security is missing: ' . $expected,
        );
    }
}
foreach ([
    'validateData(',
    'isAJAX()',
    'new Permission(\'ucp\', \'use_staff_avatars\')',
] as $expected) {
    if (!str_contains($avatarController, $expected)) {
        throw new RuntimeException('UCP avatar security is missing: ' . $expected);
    }
}
foreach (['validateData(', 'isAJAX()', 'less_than_equal_to['] as $expected) {
    if (!str_contains($expansionController, $expected)) {
        throw new RuntimeException(
            'UCP expansion validation is missing: ' . $expected,
        );
    }
}
foreach ([
    'CoreDefinition',
    'query(\'get_account_id\')',
    'query(\'get_banned\')',
    'transBegin()',
    'hasColumn(\'account\', \'expansion\')',
    'column(\'account\', \'expansion\')',
    'table(\'acl_account_groups AS membership\')',
] as $expected) {
    if (!str_contains($accountRepository, $expected)) {
        throw new RuntimeException(
            'UCP emulator or persistence contract is missing: ' . $expected,
        );
    }
}
foreach ([
    'EmulatorRegistry::for',
    'column(\'characters\', \'account\')',
    'MAX_CHARACTERS_PER_REALM',
    'CACHE_TTL',
    '->limit(self::MAX_CHARACTERS_PER_REALM)',
    'normalizeCharacter(',
    "hasColumn('characters', \$field)",
] as $expected) {
    if (!str_contains($characterReader, $expected)) {
        throw new RuntimeException(
            'UCP character query contract is missing: ' . $expected,
        );
    }
}
foreach ([
    '\'/^(?:rookie_avatar_',
    'where(\'id\', $avatarId)',
    '(int) ($avatar[\'staff\'] ?? 0) === 1 && !$allowStaff',
] as $expected) {
    if (!str_contains($avatarRepository, $expected)) {
        throw new RuntimeException(
            'UCP avatar allowlist is missing: ' . $expected,
        );
    }
}
foreach (['PasswordChanger', 'signOut()', 'updateProfile($nickname, $locale)'] as $expected) {
    if (!str_contains($ucpService, $expected)) {
        throw new RuntimeException(
            'UCP credential/session handling is missing: ' . $expected,
        );
    }
}
foreach ([
    '\'canUpdateAccountSettings\' => \'update_account\'',
    '\'canChangeExpansion\' => \'change_expansion\'',
    '\'updateAccount\'',
    '\'staff_avatars\'',
    '\'acl_account_permissions\'',
    '\'acl_roles_permissions\'',
] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('UCP ACL migration is incomplete: ' . $expected);
    }
}
if (
    !str_contains($services, 'EmulatorRegistry::for($realm->emulator)')
    || !str_contains($services, 'bool $getShared = true')
    || str_contains($services, 'application/modules')
) {
    throw new RuntimeException('UCP service wiring is not native or core-specific.');
}

$settings = require $module . '/Config/Settings.php';
$configuration = new UcpConfiguration($settings);
if ($configuration->suspiciousAttemptNotificationCooldown !== 3600) {
    throw new RuntimeException('The suspicious-attempt notification cooldown is invalid.');
}
if (is_file($module . '/Config/Links.php') || is_file($module . '/Config/Links.php.dist')) {
    throw new RuntimeException('Database-backed UCP navigation must not retain legacy link configuration.');
}

foreach (['settings.js', 'avatar.js'] as $asset) {
    $javascript = (string) file_get_contents($module . '/Assets/js/' . $asset);
    $requestSource = $asset === 'settings.js'
        ? $javascript . file_get_contents($module . '/Assets/js/form-request.js')
        : $javascript;
    foreach (['fetch(', 'X-Requested-With', 'textContent', 'csrfHash'] as $expected) {
        if (!str_contains($requestSource, $expected)) {
            throw new RuntimeException($asset . ' AJAX contract is missing: ' . $expected);
        }
    }
    foreach (['innerHTML', 'eval(', 'document.write('] as $forbidden) {
        if (str_contains($javascript, $forbidden)) {
            throw new RuntimeException($asset . ' has an unsafe sink: ' . $forbidden);
        }
    }
}

$requiredLanguageKeys = [
    'userPanel',
    'accountOverview',
    'settings',
    'changeAvatar',
    'changeExpansion',
    'invalidPassword',
    'tooManyAttempts',
    'avatarInvalid',
    'invalidExpansion',
    'configShowLanguageChooser',
    'permissionManageMenu',
    'ucpMenuTitle',
    'ucpMenuInvalidLink',
    'totpQrCode',
    'totpQrInstructions',
    'recentActivity',
    'noRecentActivity',
];
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $languageFile = $module . '/Language/' . $locale . '/Ucp.php';
    $languageSource = (string) file_get_contents($languageFile);
    $language = require $languageFile;
    if (!str_contains($languageSource, 'return $lang;')) {
        throw new RuntimeException('UCP language format is invalid: ' . $locale);
    }
    foreach ($requiredLanguageKeys as $key) {
        if (!is_string($language[$key] ?? null) || $language[$key] === '') {
            throw new RuntimeException(
                'UCP translation is missing for ' . $locale . ': ' . $key,
            );
        }
    }
}

$avatarFiles = array_filter(
    scandir($module . '/Assets/images/avatar') ?: [],
    static fn (string $name): bool => preg_match(
        '/\.(?:gif|jpe?g|png)$/i',
        $name,
    ) === 1,
);
if (
    count($avatarFiles) !== 31
    || !is_file($module . '/Assets/images/avatar/rookie_avatar_1.jpg')
    || !is_file($module . '/Assets/images/avatar/staff_1.jpg')
    || !is_file($module . '/Assets/images/avatar/staff_21.gif')
) {
    throw new RuntimeException('UCP does not own the complete avatar asset set.');
}

$compile = sys_get_temp_dir()
    . DIRECTORY_SEPARATOR
    . 'fusiongen-ucp-smarty-'
    . bin2hex(random_bytes(8));
try {
    $renderer = new SmartyRenderer($compile);
    $text = require $module . '/Language/en/Ucp.php';
    $navigation = [[
        'label' => '<unsafe-navigation>',
        'description' => '<unsafe-description>',
        'url' => '/ucp',
        'iconClass' => 'fa fa-user',
        'group' => 1,
        'active' => true,
    ]];
    $shared = [
        'navigation' => $navigation,
        'navigationLabel' => 'User panel',
        'navigationAvatarUrl' => '/avatar/rookie_avatar_1.jpg',
        'navigationAvatarPageUrl' => '/ucp/avatar',
        'navigationAvatarAlt' => 'Change avatar',
        'csrfUrl' => '/captcha/csrf',
        'text' => $text,
    ];
    $overview = $renderer->render($module . '/Views', 'overview.tpl', $shared + [
        'account' => [
            'username' => '<unsafe-user>',
            'nickname' => 'Player',
            'email' => 'p***r@example.test',
            'location' => 'Azeroth',
            'status' => 'Active',
            'memberSince' => '2026-08-11',
            'expansion' => 'Wrath',
            'vp' => 5,
            'dp' => 10,
            'totalVotes' => 20,
            'groups' => [['name' => 'Player', 'color' => '#123456']],
            'avatarImageUrl' => '',
            'settingsUrl' => '/ucp/settings',
            'avatarPageUrl' => '/ucp/avatar',
        ],
        'realms' => [[
            'realmName' => 'Realm',
            'characters' => [[
                'name' => '<unsafe-character>',
                'race' => 'Human',
                'class' => 'Warrior',
                'classId' => 1,
                'level' => 80,
                'zone' => 'Stormwind',
                'online' => true,
                'money' => ['gold' => 1, 'silver' => 2, 'copper' => 3],
                'url' => '/character/1/1',
            ]],
        ]],
        'activities' => [[
            'icon' => 'sign-in',
            'title' => '<unsafe-activity>',
            'time' => 'Today, 12:34',
            'ip' => '<unsafe-ip>',
        ]],
    ]);
    if (
        !str_contains($overview, '&lt;unsafe-user&gt;')
        || !str_contains($overview, '&lt;unsafe-character&gt;')
        || !str_contains($overview, '&lt;unsafe-navigation&gt;')
        || !str_contains($overview, '&lt;unsafe-activity&gt;')
        || !str_contains($overview, '&lt;unsafe-ip&gt;')
        || !str_contains($overview, 'class="color-c1" href="/character/1/1"')
    ) {
        throw new RuntimeException('UCP Smarty output must remain escaped.');
    }

    $settingsOutput = $renderer->render($module . '/Views', 'settings.tpl', $shared + [
        'username' => 'Account',
        'nickname' => 'Player',
        'location' => 'Azeroth',
        'showLanguageChooser' => true,
        'locales' => [['code' => 'en', 'label' => 'English', 'selected' => true]],
        'profileUrl' => '/ucp/settings/profile',
        'passwordUrl' => '/ucp/settings/password',
        'csrfName' => 'csrf_token',
        'csrfHash' => '<unsafe-token>',
        'message' => '',
    ]);
    if (substr_count($settingsOutput, 'data-csrf-url="/captcha/csrf"') !== 3
        || !str_contains($settingsController, "['js/form-request.js', 'js/settings.js']")) {
        throw new RuntimeException('UCP settings must load the coordinator first and pass an explicit CSRF URL to each AJAX form.');
    }
    if (
        !str_contains($overview, 'src="/avatar/rookie_avatar_1.jpg"')
        || !str_contains($settingsOutput, 'src="/avatar/rookie_avatar_1.jpg"')
    ) {
        throw new RuntimeException('The shared UCP navigation avatar is missing from a UCP page.');
    }
    $renderer->render($module . '/Views', 'avatar.tpl', $shared + [
        'playerAvatars' => [[
            'id' => 1,
            'name' => 'rookie_avatar_1.jpg',
            'staff' => false,
            'url' => '/avatar/rookie_avatar_1.jpg',
            'selected' => true,
        ]],
        'staffAvatars' => [],
        'changeUrl' => '/ucp/avatar',
        'csrfName' => 'csrf_token',
        'csrfHash' => 'token',
        'message' => '',
    ]);
    $renderer->render($module . '/Views', 'expansion.tpl', $shared + [
        'expansions' => [['id' => 2, 'name' => 'Wrath', 'selected' => true]],
        'action' => '/ucp/expansion',
        'csrfName' => 'csrf_token',
        'csrfHash' => 'token',
        'message' => '',
    ]);
    $security = $renderer->render($module . '/Views', 'security.tpl', $shared + [
        'emailSettingsUrl' => '/ucp/security/emails',
        'emailOptions' => [
            ['key' => 'new_device', 'label' => 'New sign-in', 'checked' => true],
            ['key' => 'password_changed', 'label' => 'Password changed', 'checked' => false],
        ],
        'supported' => true,
        'enabled' => false,
        'manualKey' => 'SECRET',
        'otpauthUri' => 'otpauth://totp/FusionGEN%3AAccount',
        'totpQrCodeUrl' => '/ucp/security/totp-qr',
        'enableUrl' => '/ucp/security/enable',
        'disableUrl' => '/ucp/security/disable',
        'hasAdminPin' => true,
        'adminPinChangeUrl' => '/ucp/security/admin-pin',
        'adminPinResetUrl' => '/ucp/security/admin-pin/reset',
        'csrfName' => 'csrf_token',
        'csrfHash' => 'token',
        'passwordMaximumLength' => 16,
        'adminPinMinimumLength' => 8,
        'adminPinMaximumLength' => 128,
        'sessionRegistryAvailable' => true,
        'revokeOtherSessionsUrl' => '/ucp/security/sessions/revoke-others',
        'deviceSessions' => [
            [
                'hash' => str_repeat('a', 64),
                'device' => 'Current browser',
                'ip' => '127.0.0.1',
                'createdAt' => '2026-09-06 10:00:00',
                'lastSeenAt' => '2026-09-06 10:05:00',
                'expiresAt' => '2026-09-06 12:05:00',
                'persistent' => false,
                'current' => true,
                'revokeUrl' => '/unused-current-session',
            ],
            [
                'hash' => str_repeat('b', 64),
                'device' => '<unsafe-device>',
                'ip' => '2001:db8::1',
                'createdAt' => '2026-09-05 10:00:00',
                'lastSeenAt' => '2026-09-06 09:00:00',
                'expiresAt' => '2026-10-06 10:00:00',
                'persistent' => true,
                'current' => false,
                'revokeUrl' => '/ucp/security/sessions/'
                    . str_repeat('b', 64) . '/revoke',
            ],
        ],
        'message' => '',
    ]);
    if (
        !str_contains($security, 'src="/ucp/security/totp-qr"')
        || !str_contains($security, 'role="tablist"')
        || substr_count($security, 'data-security-panel=') !== 4
        || !str_contains($security, 'id="security-2fa"')
        || !str_contains($security, 'id="security-emails"')
        || !str_contains($security, 'id="security-sessions"')
        || !str_contains($security, 'id="security-pin"')
        || !str_contains($security, 'action="/ucp/security/emails"')
        || !str_contains($security, 'name="emails[new_device]" value="1" checked')
        || !str_contains($security, 'name="emails[password_changed]" value="1">')
        || !str_contains($security, 'class="ucp-totp-qr"')
        || !str_contains($security, '/ucp/security/sessions/revoke-others')
        || !str_contains($security, 'This device')
        || !str_contains($security, '&lt;unsafe-device&gt;')
        || str_contains($security, '<unsafe-device>')
    ) {
        throw new RuntimeException('UCP security view integration is incomplete.');
    }
    $document = new DOMDocument();
    @$document->loadHTML($security);
    $xpath = new DOMXPath($document);
    foreach ($xpath->query('//input[@name="current_pin" or @name="new_pin" or @name="new_pin_confirm"]') as $field) {
        if ($field->hasAttribute('pattern') || $field->hasAttribute('inputmode')
            || $field->getAttribute('maxlength') !== '128'
            || $field->getAttribute('minlength') !== ($field->getAttribute('name') === 'current_pin' ? '1' : '8')) {
            throw new RuntimeException('UCP ACP password forms must support free-form passwords and legacy PINs.');
        }
    }
    if ($xpath->query('//input[@name="new_pin"]')->length !== 2) {
        throw new RuntimeException('Both ACP password change and reset forms must be rendered.');
    }
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}

echo 'UCP module contract passed.' . PHP_EOL;
