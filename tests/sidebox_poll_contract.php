<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Rendering\SmartyRenderer;
use Modules\SideboxPoll\Infrastructure\PollRepository;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$module = $root . '/modules/sidebox_poll';
$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
$provider = (string) file_get_contents($module . '/Sidebox.php');
$repository = (string) file_get_contents($module . '/Infrastructure/PollRepository.php');
$result = (string) file_get_contents($module . '/Domain/PollVoteResult.php');
$controller = (string) file_get_contents($module . '/Controllers/PollController.php');
$admin = (string) file_get_contents($module . '/Controllers/PollAdminController.php');
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$services = (string) file_get_contents($module . '/Config/Services.php');
$template = (string) file_get_contents($module . '/Views/sidebox.tpl');
$adminTemplate = (string) file_get_contents($module . '/Views/admin.tpl');
$javascript = (string) file_get_contents($module . '/Assets/js/sidebox.js');
$adminJavascript = (string) file_get_contents($module . '/Assets/js/admin.js');
$css = (string) file_get_contents($module . '/Assets/css/sidebox.css');
$adminCss = (string) file_get_contents($module . '/Assets/css/admin.css');
$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-08-11-000002_HardenPollVotes.php',
);
$integrityMigration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-02-000001_HardenPollReferentialIntegrity.php',
);
$lifecycleMigration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-02-000002_EnableConcurrentPolls.php',
);
$schema = (string) file_get_contents($root . '/install/SQL/database.sql');
$manifestTextResolver = (string) file_get_contents(
    $root . '/app/FusionGen/Localization/ManifestTextResolver.php',
);
$moduleManager = (string) file_get_contents(
    $root . '/app/FusionGen/Modules/ModuleManager.php',
);
$themeManager = (string) file_get_contents(
    $root . '/app/FusionGen/Themes/ThemeManager.php',
);
$aclRepository = (string) file_get_contents(
    $root . '/modules/admin/Infrastructure/AdminAclRepository.php',
);

foreach (['view', 'vote', 'manage', 'create', 'edit', 'delete'] as $permission) {
    if (!is_bool($manifest['permissions'][$permission]['default'] ?? null)) {
        throw new RuntimeException('Poll permission metadata is missing: ' . $permission);
    }
}
if (
    ($manifest['permissions']['view']['default'] ?? null) !== true
    || ($manifest['permissions']['vote']['default'] ?? null) !== true
    || ($manifest['permissions']['manage']['default'] ?? null) !== false
    || ($manifest['permissions']['create']['default'] ?? null) !== false
    || ($manifest['permissions']['edit']['default'] ?? null) !== false
    || ($manifest['permissions']['delete']['default'] ?? null) !== false
) {
    throw new RuntimeException('Poll permission defaults are unsafe.');
}
if (isset($manifest['configuration']) || isset($manifest['config'])) {
    throw new RuntimeException('Poll manifest must not contain operator configuration.');
}
if (
    ($manifest['name'] ?? null) !== 'SideboxPoll.moduleName'
    || ($manifest['description'] ?? null) !== 'SideboxPoll.moduleDescription'
    || !str_contains($manifestTextResolver, 'readPackagePhrase')
    || !str_contains($moduleManager, 'ManifestTextResolver::resolve(')
    || !str_contains($themeManager, 'ManifestTextResolver::resolve(')
    || !str_contains($aclRepository, 'ManifestTextResolver::resolve(')
) {
    throw new RuntimeException('Poll manifest text is not globally translatable.');
}

foreach ([
    "'sidebox_poll/state'",
    'PollController::state',
    'permission:sidebox_poll.view',
    'permission:sidebox_poll.vote',
    'permission:sidebox_poll.manage',
    'permission:sidebox_poll.create',
    'permission:sidebox_poll.edit',
    'permission:sidebox_poll.delete',
] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Poll route contract is incomplete: ' . $expected);
    }
}

foreach ([
    'SELECT * FROM ',
    'WHERE questionid = ? LIMIT 1 FOR UPDATE',
    'PollVoteResult::AlreadyVoted',
    'transBegin()',
    'transCommit()',
    'transRollback()',
    "table('sideboxes_poll_votes')",
    "table('sideboxes_poll_answers')",
    "table('sideboxes_poll_questions')",
    'ADMIN_LIMIT * self::MAX_ANSWERS',
    'ACTIVE_LIMIT',
    'normalizeCachedPolls',
    'votesFor(',
    'updateLifecycle(',
    'PollStatus::Active',
    'mb_check_encoding',
    'instanceof BaseResult',
    'JsonTranslations::value',
    'JsonTranslations::encode',
] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Poll persistence is incomplete: ' . $expected);
    }
}
foreach (['Success', 'AlreadyVoted', 'Invalid', 'Unavailable'] as $case) {
    if (!str_contains($result, 'case ' . $case)) {
        throw new RuntimeException('Poll vote result is incomplete: ' . $case);
    }
}

if (str_contains($provider, '->active()') || str_contains($provider, 'voteFor(')) {
    throw new RuntimeException('Poll sidebox must not query the CMS database during page rendering.');
}
foreach (['stateUrl', 'voteUrl', 'csrfHash', 'smartyRenderer'] as $expected) {
    if (!str_contains($provider, $expected)) {
        throw new RuntimeException('Poll sidebox shell is incomplete: ' . $expected);
    }
}
if (substr_count($provider, "'?placement=' . \$sidebox->id") !== 2) {
    throw new RuntimeException('Poll endpoints must carry the sidebox placement ID.');
}
foreach ([
    'validateData(',
    'placementProblem()',
    'canViewPlacement(',
    'max_length[10]|is_natural_no_zero',
    'stateData()',
    'PollVoteResult::Invalid',
    "'Cache-Control', 'private, no-store, max-age=0'",
    "'X-Content-Type-Options', 'nosniff'",
    "'csrfHash' => csrf_hash()",
] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Poll AJAX controller is incomplete: ' . $expected);
    }
}
foreach ([
    'MIN_ANSWERS',
    'MAX_ANSWERS',
    'validateData(',
    'mb_strtolower',
    'in_list[delete]',
    "service('cmsAuditLogger')",
    'isAJAX()',
    'in_list[draft,active,closed]',
    'updateLifecycle(',
] as $expected) {
    if (!str_contains($admin, $expected)) {
        throw new RuntimeException('Poll administration is incomplete: ' . $expected);
    }
}
if (!str_contains($services, "service('fusionDataCache')")) {
    throw new RuntimeException('Poll reads must use the shared bounded cache.');
}

foreach ([
    'data-state-url',
    'data-poll-loading',
    'data-poll-form',
    'data-poll-results',
    'data-poll-toggle',
    'data-poll-navigation',
    'data-poll-previous',
    'data-poll-next',
] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Poll Smarty shell is incomplete: ' . $expected);
    }
}
if (str_contains($template . $adminTemplate, '<script') || str_contains($template, 'style=')) {
    throw new RuntimeException('Poll Smarty templates must not contain inline scripts or styles.');
}
foreach ([
    'data-poll-admin-create',
    'data-poll-admin-delete',
    'data-poll-admin-lifecycle',
    'data-confirm',
    '{$questionValues[$locale]}',
    '{$answer[$locale]}',
] as $expected) {
    if (!str_contains($adminTemplate, $expected)) {
        throw new RuntimeException('Poll admin Smarty template is incomplete: ' . $expected);
    }
}

foreach ([
    'fetch(',
    'AbortController',
    '5000',
    'same-origin',
    'textContent',
    'replaceChildren',
    'Number.isSafeInteger',
    'window.location.origin',
    'currentIndex',
    'payload.polls',
] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Poll public JavaScript is incomplete: ' . $expected);
    }
}
foreach (['fetch(', 'AbortController', 'FusionGenAdmin', 'textContent', 'remove()'] as $expected) {
    if (!str_contains($adminJavascript, $expected)) {
        throw new RuntimeException('Poll admin JavaScript is incomplete: ' . $expected);
    }
}
foreach (['innerHTML', 'insertAdjacentHTML', 'document.write', 'eval('] as $unsafe) {
    if (str_contains($javascript . $adminJavascript, $unsafe)) {
        throw new RuntimeException('Poll JavaScript contains an unsafe DOM sink: ' . $unsafe);
    }
}
foreach (['poll_question', 'poll_answer', 'poll_votes_count', 'poll_bar', 'poll_bar_fill'] as $legacyClass) {
    if (!str_contains($javascript . $css, $legacyClass)) {
        throw new RuntimeException('Poll theme compatibility class is missing: ' . $legacyClass);
    }
}
if (!str_contains($adminCss, 'sidebox-poll-admin__answers')) {
    throw new RuntimeException('Poll administration CSS is missing.');
}

foreach ([
    '`vote_id` bigint UNSIGNED NOT NULL AUTO_INCREMENT',
    'UNIQUE INDEX `fg_poll_question_user`',
    'CONSTRAINT `fg_poll_vote_answer`',
    '`status` varchar(16)',
    '`starts_at` int',
    '`ends_at` int',
    'INDEX `fg_poll_active_schedule`',
    '`answer` text',
    '`question` text',
] as $expected) {
    if (!str_contains($schema, $expected)) {
        throw new RuntimeException('Fresh-install poll schema is incomplete: ' . $expected);
    }
}
foreach (['hasIndex(', 'fg_poll_question_user', 'fg_poll_answer'] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('Poll hardening migration is not idempotent: ' . $expected);
    }
}
foreach (['fg_poll_question_answer', 'fg_poll_vote_answer', 'modifyColumn', 'hasForeignKey('] as $expected) {
    if (!str_contains($integrityMigration, $expected)) {
        throw new RuntimeException('Poll referential-integrity migration is incomplete: ' . $expected);
    }
}
foreach (['legacySchema', 'select(\'*\')', 'fg_poll_active_schedule', 'status', 'starts_at', 'ends_at'] as $expected) {
    if (!str_contains($lifecycleMigration, $expected)) {
        throw new RuntimeException('Poll lifecycle migration is incomplete: ' . $expected);
    }
}

$languageKeys = [
    'moduleName',
    'moduleDescription',
    'noPoll',
    'results',
    'options',
    'vote',
    'votes',
    'previous',
    'next',
    'loginToVote',
    'loading',
    'unavailable',
    'voteFailed',
    'invalidVote',
    'voteSaved',
    'alreadyVoted',
    'adminTitle',
    'confirmDelete',
    'pollCreated',
    'pollUpdated',
    'invalidSchedule',
    'pollDeleted',
];
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $module . '/Language/' . $locale . '/SideboxPoll.php';
    foreach ($languageKeys as $key) {
        if (!is_string($language[$key] ?? null) || $language[$key] === '') {
            throw new RuntimeException(
                'Poll is missing ' . $locale . ' translation ' . $key . '.',
            );
        }
    }
}

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-poll-' . bin2hex(random_bytes(8));
try {
    $renderer = new SmartyRenderer($compile);
    $output = $renderer->render(
        $module . '/Views',
        'sidebox.tpl',
        [
            'stateUrl' => '/sidebox_poll/state?value=<unsafe>',
            'voteUrl' => '/sidebox_poll/vote',
            'loginUrl' => '/login',
            'csrfName' => 'csrf_test_name',
            'csrfHash' => 'csrf-value',
            'text' => [
                'moduleName' => 'Poll',
                'noPoll' => 'No poll',
                'results' => 'Results',
                'options' => 'Options',
                'vote' => 'Vote',
                'loginToVote' => 'Login',
                'loading' => 'Loading',
                'unavailable' => 'Unavailable',
                'voteFailed' => 'Failed',
                'votes' => 'votes',
                'previous' => 'Previous',
                'next' => 'Next',
            ],
        ],
    );
    if (
        !str_contains($output, 'data-state-url="/sidebox_poll/state?value=&lt;unsafe&gt;"')
        || str_contains($output, 'value=<unsafe>')
    ) {
        throw new RuntimeException('Poll Smarty shell did not render or escape safely.');
    }

    $adminOutput = $renderer->render(
        $module . '/Views',
        'admin.tpl',
        [
            'polls' => [[
                'questionId' => 1,
                'question' => 'Question <unsafe>',
                'answers' => [[
                    'id' => 1,
                    'answer' => 'Answer <unsafe>',
                    'votes' => 1,
                    'percent' => 100,
                ]],
                'total' => 1,
                'status' => 'active',
                'statusLabel' => 'Active',
                'startsInput' => '',
                'endsInput' => '',
                'lifecycleUrl' => '/admin/polls/1/lifecycle',
                'editUrl' => '/admin/polls/1',
            ]],
            'pollCount' => 1,
            'showList' => true,
            'showCreate' => true,
            'createUrl' => '/new',
            'indexUrl' => '/admin/polls',
            'hasPolls' => true,
            'action' => '/admin/polls',
            'deleteBaseUrl' => '/admin/polls',
            'csrfName' => 'csrf_test_name',
            'csrfHash' => 'csrf-value',
            'errors' => [],
            'hasErrors' => false,
            'questionValues' => [
                'en' => '<unsafe>',
                'fr' => '',
                'es' => '',
                'ro' => '',
                'de' => '',
            ],
            'answerValues' => [
                ['en' => '<unsafe>', 'fr' => '', 'es' => '', 'ro' => '', 'de' => ''],
                ['en' => 'Safe', 'fr' => '', 'es' => '', 'ro' => '', 'de' => ''],
            ],
            'locales' => ['en', 'fr', 'es', 'ro', 'de'],
            'localesCsv' => 'en,fr,es,ro,de',
            'statusValue' => 'active',
            'statusOptions' => [
                ['value' => 'draft', 'label' => 'Draft'],
                ['value' => 'active', 'label' => 'Active'],
                ['value' => 'closed', 'label' => 'Closed'],
            ],
            'startsValue' => '',
            'endsValue' => '',
            'canCreate' => true,
            'canEdit' => true,
            'canDelete' => true,
            'text' => [
                'editPoll' => 'Edit poll',
                'adminTitle' => 'Polls',
                'pollCount' => 'Poll count',
                'currentPoll' => 'Current',
                'question' => 'Question',
                'answer' => 'Answer',
                'addAnswer' => 'Add',
                'removeAnswer' => 'Remove',
                'createPoll' => 'Create',
                'deletePoll' => 'Delete',
                'confirmDelete' => 'Confirm',
                'totalVotes' => 'Total',
                'status' => 'Status',
                'statusDraft' => 'Draft',
                'statusActive' => 'Active',
                'statusClosed' => 'Closed',
                'startsAt' => 'Starts',
                'endsAt' => 'Ends',
                'saveLifecycle' => 'Save',
                'noPoll' => 'No poll',
                'unavailable' => 'Unavailable',
            ],
        ],
        false,
    );
    if (
        !str_contains($adminOutput, 'Question &lt;unsafe&gt;')
        || !str_contains($adminOutput, 'Answer &lt;unsafe&gt;')
        || str_contains($adminOutput, 'Question <unsafe>')
    ) {
        throw new RuntimeException('Poll admin Smarty did not escape stored content safely.');
    }
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}

require_once $module . '/Infrastructure/PollRepository.php';
$repositoryInstance = (new ReflectionClass(PollRepository::class))
    ->newInstanceWithoutConstructor();
$positiveId = new ReflectionMethod($repositoryInstance, 'positiveId');
$text = new ReflectionMethod($repositoryInstance, 'text');
if (
    $positiveId->invoke($repositoryInstance, '2147483647') !== 2_147_483_647
    || $positiveId->invoke($repositoryInstance, '2147483648') !== 0
    || $positiveId->invoke($repositoryInstance, '01') !== 0
    || $text->invoke($repositoryInstance, " Poll\0 ", 50) !== 'Poll'
    || $text->invoke($repositoryInstance, str_repeat('x', 51), 50) !== ''
) {
    throw new RuntimeException('Poll database values are not normalized safely.');
}

foreach (['MX_Controller', 'CI_Model', 'get_instance()', '$_GET', '$_POST'] as $legacy) {
    if (str_contains($provider . $repository . $controller . $admin, $legacy)) {
        throw new RuntimeException('Poll retains a forbidden legacy API: ' . $legacy);
    }
}
if (is_dir($root . '/application/modules/sidebox_poll')) {
    throw new RuntimeException('The legacy poll sidebox must remain removed.');
}

echo 'Poll sidebox contract passed.' . PHP_EOL;
