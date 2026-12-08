<?php

declare(strict_types=1);

use FusionGen\Rendering\SmartyRenderer;

require dirname(__DIR__) . '/vendor/autoload.php';
defined('WRITEPATH') || define('WRITEPATH', sys_get_temp_dir() . DIRECTORY_SEPARATOR);

$root = dirname(__DIR__);
$module = $root . '/modules/messages';
$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    32,
    JSON_THROW_ON_ERROR,
);
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$services = (string) file_get_contents($module . '/Config/Services.php');
$controller = (string) file_get_contents($module . '/Controllers/MessagesController.php');
$repository = (string) file_get_contents($module . '/Infrastructure/PrivateMessageRepository.php');
$pageRenderer = (string) file_get_contents($module . '/Services/MessagesPageRenderer.php');
$javascript = (string) file_get_contents($module . '/Assets/js/messages.js');
$styles = (string) file_get_contents($module . '/Assets/css/messages.css');
$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-07-000001_CreatePrivateMessages.php',
);
$schema = (string) file_get_contents($root . '/install/SQL/database.sql');
$release = json_decode(
    (string) file_get_contents($root . '/fusiongen.json'),
    true,
    32,
    JSON_THROW_ON_ERROR,
);
$configuration = require $module . '/Config/Messages.php';
$fields = require $module . '/Config/Configuration.php';

if (isset($manifest['configuration'])) {
    throw new RuntimeException('Private-message configuration must not be stored in the manifest.');
}
foreach (['view', 'compose', 'reply', 'delete'] as $permission) {
    if (
        ($manifest['permissions'][$permission]['default'] ?? null) !== true
    ) {
        throw new RuntimeException('Private-message ACL metadata is incomplete: ' . $permission);
    }
}
foreach (['messages_per_page', 'conversation_limit', 'recipient_suggestion_limit', 'title_max_length', 'message_max_length', 'minimum_send_interval_seconds'] as $field) {
    if (($fields[$field]['file'] ?? null) !== 'Config/Messages.php' || !array_key_exists($field, $configuration)) {
        throw new RuntimeException('Operator-editable message configuration is incomplete: ' . $field);
    }
}
foreach ([
    "'messages',",
    "'messages/inbox',",
    "'messages/sent',",
    "'messages/create',",
    "'messages/recipients',",
    "'messages/read/(:num)',",
    "'messages/read/(:num)/reply',",
    "'messages/(:num)/delete',",
    "'messages/clear',",
    "['as' => 'messages.send']",
    'permission:messages.',
] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Private-message route is missing: ' . $expected);
    }
}
if (
    str_contains($routes, "get('messages/clear")
    || str_contains($routes, "get('messages/(:num)/delete")
    || str_contains($controller, '$_POST')
    || str_contains($controller, 'MX_Controller')
) {
    throw new RuntimeException('Private-message mutations must not use legacy APIs or GET requests.');
}
foreach ([
    'validateData(',
    'PageNotFoundException',
    "module_service('ucp', 'pages')",
    'renderModule(',
    "setHeader('Cache-Control', 'no-store, private')",
    'MessageRateLimitException',
    "csrf_token()",
    "csrf_hash()",
] as $expected) {
    if (!str_contains($controller . $services . $pageRenderer, $expected)) {
        throw new RuntimeException('Private-message controller contract is incomplete: ' . $expected);
    }
}
foreach ([
    "select('pm.*",
    "select('*')",
    'FOR UPDATE',
    'transBegin()',
    'transCommit()',
    'deleted_user',
    'deleted_sender',
    "->limit(",
    'ownedMessage(',
    'SUM(CASE WHEN user_id = ?',
] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Private-message persistence is incomplete: ' . $expected);
    }
}
if (!str_contains($services, 'MessagesConfiguration') || !str_contains($services, 'PrivateMessageRepository')) {
    throw new RuntimeException('Private-message services are not discoverable through the module service provider.');
}
foreach (['private_message', 'private_message_sender', 'menu_ucp', "'messages'"] as $expected) {
    if (!str_contains($migration, $expected) || !str_contains($schema, str_replace("'", '', $expected))) {
        throw new RuntimeException('Fresh or upgraded private-message schema is incomplete: ' . $expected);
    }
}
if (
    !str_contains($schema, 'private_message_inbox')
    || !str_contains($schema, 'account_data_nickname')
    || !str_contains($migration, "['user_id', 'deleted_user', 'time', 'id']")
    || !str_contains($migration, "getIndexData('account_data')")
) {
    throw new RuntimeException('Private-message mailbox indexes are incomplete.');
}
if (!is_string($release['databaseMigration'] ?? null)
    || preg_match('/^\d{4}-\d{2}-\d{2}-\d{6}$/D', $release['databaseMigration']) !== 1
    || strcmp($release['databaseMigration'], '2026-09-07-000001') < 0) {
    throw new RuntimeException('The release migration level does not include private messages.');
}
foreach (['AbortController', "credentials: 'same-origin'", 'replaceChildren', 'textContent', 'window.Swal.fire', 'window.confirm'] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Private-message JavaScript is incomplete: ' . $expected);
    }
}
foreach (['innerHTML', 'eval(', 'document.write('] as $unsafeSink) {
    if (str_contains($javascript, $unsafeSink)) {
        throw new RuntimeException('Private-message JavaScript contains an unsafe sink: ' . $unsafeSink);
    }
}
foreach (['white-space: pre-wrap', '@media (max-width:', 'prefers-reduced-motion'] as $expected) {
    if (!str_contains($styles, $expected)) {
        throw new RuntimeException('Private-message responsive styling is incomplete: ' . $expected);
    }
}

$requiredLanguageKeys = [
    'title',
    'inbox',
    'sent',
    'compose',
    'conversationCount',
    'recipientInvalid',
    'sendTooFast',
    'messageSent',
    'mailboxCleared',
    'manifestName',
    'manifestDescription',
    'permissionView',
    'permissionCompose',
    'permissionReply',
    'permissionDelete',
];
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $module . '/Language/' . $locale . '/Messages.php';
    foreach ($requiredLanguageKeys as $key) {
        if (!is_string($language[$key] ?? null) || trim($language[$key]) === '') {
            throw new RuntimeException('Private-message translation is missing: ' . $locale . '.' . $key);
        }
    }
}

$templates = ['index.tpl', 'compose.tpl', 'read.tpl', 'navigation.tpl'];
foreach ($templates as $template) {
    $source = (string) file_get_contents($module . '/Views/' . $template);
    if (preg_match('/\bnofilter\b|<script\b/i', $source) === 1) {
        throw new RuntimeException('Private-message template contains unsafe inline output: ' . $template);
    }
}

$navigation = [[
    'label' => 'Messages',
    'description' => '',
    'url' => '/messages',
    'iconClass' => 'fa fa-envelope',
    'group' => 1,
    'groupStart' => false,
    'active' => true,
]];
$text = require $module . '/Language/en/Messages.php';
$message = [
    'id' => 1,
    'title' => '<Subject>',
    'message' => '<script>alert(1)</script>',
    'correspondent' => '<User>',
    'profileUrl' => '/profile/2',
    'author' => '<User>',
    'authorUrl' => '/profile/2',
    'avatarUrl' => '',
    'createdAt' => '2026-09-07 10:00',
    'createdAtIso' => '2026-09-07T10:00:00+00:00',
    'unread' => true,
    'readUrl' => '/messages/read/1',
    'deleteUrl' => '/messages/1/delete',
    'box' => 'inbox',
    'own' => false,
];
$common = [
    'navigation' => $navigation,
    'navigationLabel' => 'User panel',
    'csrfName' => 'csrf_test',
    'csrfHash' => 'hash',
    'text' => $text,
];
$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-messages-' . bin2hex(random_bytes(8));
try {
    $smarty = new SmartyRenderer($compile);
    $index = $smarty->render($module . '/Views', 'index.tpl', $common + [
        'messages' => [$message],
        'hasMessages' => true,
        'mailbox' => 'inbox',
        'isInbox' => true,
        'inboxCount' => 1,
        'sentCount' => 0,
        'canCompose' => true,
        'canDelete' => true,
        'inboxUrl' => '/messages/inbox',
        'sentUrl' => '/messages/sent',
        'composeUrl' => '/messages/create',
        'clearUrl' => '/messages/clear',
        'pagination' => [['page' => 1, 'url' => '/messages/inbox', 'current' => true]],
        'hasPagination' => false,
        'previousUrl' => '',
        'nextUrl' => '',
        'notice' => '',
    ]);
    $compose = $smarty->render($module . '/Views', 'compose.tpl', $common + [
        'form' => ['recipient' => '<User>', 'title' => '<Subject>', 'message' => '<Body>'],
        'errors' => [],
        'hasErrors' => false,
        'sendUrl' => '/messages',
        'recipientsUrl' => '/messages/recipients',
        'backUrl' => '/messages/inbox',
        'titleMaxLength' => 50,
        'messageMaxLength' => 5000,
    ]);
    $read = $smarty->render($module . '/Views', 'read.tpl', $common + [
        'correspondent' => '<User>',
        'messages' => [$message],
        'conversationCount' => '1 message in this conversation',
        'reply' => '',
        'errors' => [],
        'hasErrors' => false,
        'canReply' => true,
        'canDelete' => true,
        'replyUrl' => '/messages/read/1/reply',
        'backUrl' => '/messages/inbox',
        'messageMaxLength' => 5000,
        'notice' => '',
    ]);
    foreach ([$index, $compose, $read] as $output) {
        if (str_contains($output, '<script>alert(1)</script>') || str_contains($output, '<Subject>')) {
            throw new RuntimeException('Private-message Smarty output was not escaped.');
        }
    }
} finally {
    if (is_dir($compile)) {
        foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($compile);
    }
}

echo 'Private messages module contract passed.' . PHP_EOL;
