<?php

namespace Modules\Admin\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Site;
use FusionGen\Authorization\Permission;
use FusionGen\Email\EmailTemplateRepository;
use FusionGen\Email\MailQueueRepository;
use Modules\Admin\Infrastructure\AdminOperationsRepository;
use Modules\Admin\Services\AdminPageRenderer;
use Modules\Admin\Services\CmsBackupManager;
use Psr\Log\LoggerInterface;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;

/** Dashboard, audit, cache, session-presence, email and backup operations. */
final class OperationsAdminController extends Controller
{
    private AdminOperationsRepository $operations;
    private AdminPageRenderer $renderer;
    private CmsBackupManager $backups;
    private MailQueueRepository $mailQueue;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void
    {
        parent::initController($request, $response, $logger);
        $database = db_connect();
        $this->operations = new AdminOperationsRepository(
            $database,
            module_service('admin', 'visitorStatistics'),
        );
        $this->renderer = module_service('admin', 'pageRenderer');
        $this->backups = module_service('admin', 'backupManager');
        $this->mailQueue = service('mailQueueRepository');
    }

    public function dashboard(): string
    {
        $metrics = [];
        $statistics = $this->operations->dashboard();
        $activeVisitors = $statistics['activeVisitors'];
        unset($statistics['activeVisitors']);
        foreach ($statistics as $key => $value) {
            $metrics[] = [
                'key' => $key,
                'label' => $this->text($key),
                'value' => $value,
                'icon' => match ($key) {
                    'viewsToday' => 'bx-show',
                    'viewsMonth' => 'bx-bar-chart-alt-2',
                    'signupsToday' => 'bx-user-plus',
                    'signupsMonth' => 'bx-group',
                    'incomeMonth' => 'bx-wallet',
                    'votesMonth' => 'bx-upvote',
                    default => 'bx-line-chart',
                },
            ];
        }

        $showVisitorGraph = !config(Site::class)->disableVisitorGraph;
        $showUpdateStatus = service('authorization')->isGranted(
            new Permission('admin', 'manage_updates'),
        );
        $runtimeInformation = module_service('admin', 'runtimeInformation')->read();

        return $this->render('dashboard', [
            'metrics' => $metrics,
            'activeVisitors' => $activeVisitors,
            'runtimeInformation' => $this->runtimeInformation($runtimeInformation),
            'showVisitorGraph' => $showVisitorGraph,
            'visitorGraph' => $showVisitorGraph ? $this->operations->visitorGraph() : [],
            'showUpdateStatus' => $showUpdateStatus,
            'updateStatusUrl' => site_url('admin/updates/dashboard'),
            'updatesUrl' => site_url('admin/updates'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function logs(): ResponseInterface|string
    {
        $input = [
            'module' => trim((string) $this->request->getGet('module')),
            'search' => trim((string) $this->request->getGet('search')),
            'page' => max(1, (int) $this->request->getGet('page')),
            'file' => trim((string) $this->request->getGet('file')),
        ];
        if (!$this->validateData($input, [
            'module' => 'permit_empty|max_length[80]|regex_match[/^[a-zA-Z0-9_-]*$/]',
            'search' => 'permit_empty|max_length[120]',
            'page' => 'required|integer|greater_than[0]|less_than_equal_to[10000]',
            'file' => 'permit_empty|regex_match[/^log-[0-9]{4}-[0-9]{2}-[0-9]{2}\\.log$/]',
        ])) {
            return $this->response->setStatusCode(422)->setBody($this->render('logs', ['logs' => [], 'errors' => $this->validator->getErrors()]));
        }
        $limit = 50;

        return $this->render('logs', [
            'logs' => $this->operations->websiteLogs($input['module'], $input['search'], ($input['page'] - 1) * $limit, $limit),
            'module' => $input['module'],
            'search' => $input['search'],
            'page' => $input['page'],
            'previousUrl' => $input['page'] > 1 ? $this->logUrl($input, $input['page'] - 1) : '',
            'nextUrl' => $this->logUrl($input, $input['page'] + 1),
            'systemLogFiles' => $this->systemLogFiles(),
            'selectedLogFile' => $input['file'],
            'systemLog' => $this->systemLog($input['file']),
        ]);
    }

    public function email(): string
    {
        $templates = $this->operations->emailTemplates();
        foreach ($templates as &$template) {
            $template['content'] = $this->templateContent((int) $template['id']);
            $template['saveUrl'] = site_url('admin/email/templates/' . (int) $template['id']);
        }

        return $this->render('email', [
            'emailLogs' => $this->operations->emailLogs(),
            'templates' => $templates,
            'mailQueue' => $this->mailQueueRows(),
        ]);
    }

    public function retryQueuedEmail(int $id): ResponseInterface|string
    {
        if (!$this->validateData(
            [
                'id' => $id,
                'confirm' => (string) $this->request->getPost('confirm'),
            ],
            [
                'id' => 'required|integer|greater_than[0]',
                'confirm' => 'required|in_list[retry]',
            ],
        )) {
            return $this->response->setStatusCode(422)->setBody($this->render('email', [
                'errors' => $this->validator->getErrors(),
            ]));
        }
        if (!$this->mailQueue->retryFailed($id)) {
            return $this->response->setStatusCode(409)->setBody($this->render('email', [
                'errors' => ['mailQueue' => $this->text('mailQueueActionUnavailable')],
            ]));
        }

        service('mailQueueScheduler')->schedule();

        return $this->redirectWithMessage('email', 'mailQueueRetried');
    }

    public function discardQueuedEmail(int $id): ResponseInterface|string
    {
        if (!$this->validateData(
            [
                'id' => $id,
                'confirm' => (string) $this->request->getPost('confirm'),
            ],
            [
                'id' => 'required|integer|greater_than[0]',
                'confirm' => 'required|in_list[discard]',
            ],
        )) {
            return $this->response->setStatusCode(422)->setBody($this->render('email', [
                'errors' => $this->validator->getErrors(),
            ]));
        }
        if (!$this->mailQueue->discardFailed($id)) {
            return $this->response->setStatusCode(409)->setBody($this->render('email', [
                'errors' => ['mailQueue' => $this->text('mailQueueActionUnavailable')],
            ]));
        }

        return $this->redirectWithMessage('email', 'mailQueueDiscarded');
    }

    public function saveEmailTemplate(int $id): ResponseInterface|string
    {
        $input = ['content' => (string) $this->request->getPost('content')];
        if (!$this->validateData($input, ['content' => 'required|max_length[100000]'])) {
            return $this->response->setStatusCode(422)->setBody($this->render('email', [
                'emailLogs' => $this->operations->emailLogs(),
                'templates' => $this->operations->emailTemplates(),
                'errors' => $this->validator->getErrors(),
            ]));
        }
        try {
            $this->writeTemplate($id, $input['content']);
        } catch (Throwable $exception) {
            return $this->failure('email', $exception);
        }

        return $this->redirectWithMessage('email', 'saved');
    }

    public function cache(): string
    {
        return $this->render('cache', ['cache' => $this->cacheStats()]);
    }

    public function clearCache(): ResponseInterface|string
    {
        $confirmation = ['confirm' => $this->request->getPost('confirm')];
        if (!$this->validateData($confirmation, ['confirm' => 'required|in_list[clear]'])) {
            return $this->response->setStatusCode(422)->setBody($this->render('cache', [
                'cache' => $this->cacheStats(),
                'errors' => $this->validator->getErrors(),
            ]));
        }
        try {
            service('cache')->clean();
            $this->clearDirectory(WRITEPATH . 'cache');
            $this->clearDirectory(WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'smarty');
        } catch (Throwable $exception) {
            return $this->failure('cache', $exception);
        }

        return $this->redirectWithMessage('cache', 'cacheCleared');
    }

    public function sessions(): string
    {
        return $this->render('sessions', ['visitors' => $this->operations->activeVisitors()]);
    }

    public function purgeSessions(): ResponseInterface|string
    {
        if (!$this->validateData(
            ['confirm' => $this->request->getPost('confirm')],
            ['confirm' => 'required|in_list[purge]'],
        )) {
            return $this->response->setStatusCode(422)->setBody($this->render('sessions', [
                'visitors' => $this->operations->activeVisitors(),
                'errors' => $this->validator->getErrors(),
            ]));
        }
        $count = $this->operations->purgeExpiredVisitors();
        service('session')->setFlashdata('admin_operations_message', lang('Admin.presencePurged', [$count]));

        return $this->response->redirect(site_url('admin/sessions'));
    }

    public function backups(): string
    {
        return $this->render('backups', ['backups' => $this->backups->all()]);
    }

    public function createBackup(): ResponseInterface|string
    {
        if (!$this->validateData(
            ['confirm' => $this->request->getPost('confirm')],
            ['confirm' => 'required|in_list[create]'],
        )) {
            return $this->response->setStatusCode(422)->setBody($this->render('backups', [
                'backups' => $this->backups->all(),
                'errors' => $this->validator->getErrors(),
            ]));
        }
        try {
            $manager = module_service('admin', 'databaseBackups');
            foreach ($manager->targets() as $target) {
                if ($target['cms']) {
                    $manager->queue($target['id']);
                    return $this->redirectWithMessage('backups', 'databaseBackups.queued');
                }
            }
            throw new RuntimeException('backup_target_missing');
        } catch (Throwable $exception) {
            return $this->failure('backups', $exception);
        }
    }

    public function downloadBackup(int $id): DownloadResponse|ResponseInterface|string
    {
        try {
            $path = $this->backups->verifiedPath($id);

            return $this->response->download($path, null)->setFileName(basename($path));
        } catch (Throwable $exception) {
            return $this->failure('backups', $exception);
        }
    }

    public function deleteBackup(int $id): ResponseInterface|string
    {
        if (!$this->validateData(
            ['confirm' => $this->request->getPost('confirm')],
            ['confirm' => 'required|in_list[delete]'],
        )) {
            return $this->response->setStatusCode(422)->setBody($this->render('backups', [
                'backups' => $this->backups->all(),
                'errors' => $this->validator->getErrors(),
            ]));
        }
        try {
            $this->backups->delete($id);
        } catch (Throwable $exception) {
            return $this->failure('backups', $exception);
        }

        return $this->redirectWithMessage('backups', 'backupDeleted');
    }

    public function restoreBackup(int $id): ResponseInterface|string
    {
        $input = ['confirm' => (string) $this->request->getPost('confirm')];
        if (!$this->validateData($input, ['confirm' => 'required|in_list[restore]'])) {
            return $this->response->setStatusCode(422)->setBody($this->render('backups', [
                'backups' => $this->backups->all(),
                'errors' => $this->validator->getErrors(),
            ]));
        }
        try {
            $this->backups->restore($id);
        } catch (Throwable $exception) {
            return $this->failure('backups', $exception);
        }

        return $this->redirectWithMessage('backups', 'backupRestored');
    }

    /** @param array<string, mixed> $data */
    private function render(string $section, array $data): string
    {
        if ($section === 'email') {
            $data['emailLogs'] ??= $this->operations->emailLogs();
            $data['templates'] = $this->emailTemplates($data['templates'] ?? $this->operations->emailTemplates());
            $data['mailQueue'] ??= $this->mailQueueRows();
        } elseif ($section === 'cache') {
            $data['cache'] ??= $this->cacheStats();
        } elseif ($section === 'sessions') {
            $data['visitors'] ??= $this->operations->activeVisitors();
        } elseif ($section === 'backups') {
            $data['backups'] ??= $this->backups->all();
            $data['databaseBackupRows'] = module_service('admin', 'databaseBackups')->view();
            $data['databaseBackupText'] = lang('Admin.databaseBackups');
        }
        $errors = is_array($data['errors'] ?? null) ? $data['errors'] : [];
        $message = (string) service('session')->getFlashdata('admin_operations_message');

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'operations_index.tpl', $data + [
            'section' => $section,
            'sectionTitle' => $this->text($section . 'Title'),
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'message' => $message,
            'hasMessage' => $message !== '',
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'text' => $this->texts(),
            'baseUrl' => site_url('admin/' . $section),
        ], title: $this->text($section . 'Title'), locale: $this->request->getLocale());
    }

    /** @param array<string, int|string> $input */
    private function logUrl(array $input, int $page): string
    {
        return site_url('admin/logs') . '?' . http_build_query(['module' => $input['module'], 'search' => $input['search'], 'page' => $page]);
    }

    /** @return list<string> */
    private function systemLogFiles(): array
    {
        if (is_link(WRITEPATH . 'logs')) {
            return [];
        }
        $files = glob(WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . 'log-????-??-??.log') ?: [];
        $names = array_map(
            'basename',
            array_filter($files, static fn (string $path): bool => is_file($path) && !is_link($path)),
        );
        rsort($names, SORT_STRING);

        return array_slice($names, 0, 90);
    }

    private function systemLog(string $name): string
    {
        if ($name === '') {
            $name = $this->systemLogFiles()[0] ?? '';
        }
        if (preg_match('/^log-[0-9]{4}-[0-9]{2}-[0-9]{2}\.log$/', $name) !== 1) {
            return '';
        }
        $directory = realpath(WRITEPATH . 'logs');
        $requestedPath = WRITEPATH . 'logs' . DIRECTORY_SEPARATOR . $name;
        $path = realpath($requestedPath);
        if (
            $directory === false
            || is_link(WRITEPATH . 'logs')
            || is_link($requestedPath)
            || $path === false
            || !is_file($path)
            || !str_starts_with($path, $directory . DIRECTORY_SEPARATOR)
        ) {
            return '';
        }
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return '';
        }
        try {
            $size = (int) filesize($path);
            $length = min($size, 262144);
            if ($length <= 0) {
                return '';
            }
            fseek($handle, -$length, SEEK_END);
            $contents = fread($handle, $length);

            return is_string($contents) ? $contents : '';
        } finally {
            fclose($handle);
        }
    }

    private function templateContent(int $id): string
    {
        try {
            $name = (new EmailTemplateRepository(db_connect()))->templateName($id);
            $directoryPath = APPPATH . 'Views' . DIRECTORY_SEPARATOR . 'email_templates';
            $path = $directoryPath . DIRECTORY_SEPARATOR . $name;
            $directory = realpath($directoryPath);
            $resolved = realpath($path);
            if (
                $directory === false
                || is_link($directoryPath)
                || is_link($path)
                || $resolved === false
                || !is_file($resolved)
                || !str_starts_with($resolved, $directory . DIRECTORY_SEPARATOR)
            ) {
                return '';
            }
            $content = file_get_contents($resolved);

            return is_string($content) ? $content : '';
        } catch (Throwable) {
            return '';
        }
    }

    /** @param list<array<string, mixed>> $templates
     *  @return list<array<string, mixed>>
     */
    private function emailTemplates(array $templates): array
    {
        foreach ($templates as &$template) {
            $template['content'] = $this->templateContent((int) $template['id']);
            $template['saveUrl'] = site_url('admin/email/templates/' . (int) $template['id']);
        }

        return $templates;
    }

    private function writeTemplate(int $id, string $content): void
    {
        $name = (new EmailTemplateRepository(db_connect()))->templateName($id);
        $directoryPath = APPPATH . 'Views' . DIRECTORY_SEPARATOR . 'email_templates';
        $directory = realpath($directoryPath);
        if ($directory === false || is_link($directoryPath) || !is_writable($directory)) {
            throw new RuntimeException('The email template directory is not writable.');
        }
        $path = $directory . DIRECTORY_SEPARATOR . $name;
        if (is_link($path) || (file_exists($path) && !is_file($path))) {
            throw new RuntimeException('The email template path is unsafe.');
        }
        $temporary = tempnam($directory, 'fusiongen-email-');
        if ($temporary === false || file_put_contents($temporary, $content, LOCK_EX) === false) {
            if (is_string($temporary) && is_file($temporary)) {
                unlink($temporary);
            }
            throw new RuntimeException('The email template could not be written.');
        }
        @chmod($temporary, 0640);
        $previous = null;
        if (is_file($path)) {
            $previous = $path . '.previous-' . bin2hex(random_bytes(8));
            if (!rename($path, $previous)) {
                @unlink($temporary);
                throw new RuntimeException('The email template could not be replaced.');
            }
        }
        if (!rename($temporary, $path)) {
            @unlink($temporary);
            if ($previous !== null) {
                @rename($previous, $path);
            }
            throw new RuntimeException('The email template could not be written.');
        }
        if ($previous !== null) {
            @unlink($previous);
        }
        @chmod($path, 0640);
    }

    /** @return array{files: int, bytes: int} */
    private function cacheStats(): array
    {
        $files = 0;
        $bytes = 0;
        foreach ([WRITEPATH . 'cache'] as $directory) {
            if (!is_dir($directory)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $files++;
                    $bytes += $file->getSize();
                }
            }
        }

        return ['files' => $files, 'bytes' => $bytes];
    }

    private function clearDirectory(string $directory): void
    {
        if (is_link($directory)) {
            return;
        }
        $root = realpath($directory);
        $writeRoot = realpath(WRITEPATH);
        if ($root === false || $writeRoot === false || !str_starts_with($root . DIRECTORY_SEPARATOR, $writeRoot . DIRECTORY_SEPARATOR)) {
            return;
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $file) {
            $path = $file->getRealPath();
            if ($path === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR)) {
                continue;
            }
            if ($file->isDir()) {
                @rmdir($path);
            } elseif (!in_array($file->getFilename(), ['index.html', '.htaccess'], true)) {
                @unlink($path);
            }
        }
    }

    private function redirectWithMessage(string $section, string $key): ResponseInterface
    {
        service('session')->setFlashdata('admin_operations_message', $this->text($key));

        return $this->response->redirect(site_url('admin/' . $section));
    }

    private function failure(string $section, Throwable $exception): ResponseInterface|string
    {
        log_message('error', 'Admin operation failed: {message}', ['message' => $exception->getMessage()]);

        return $this->response->setStatusCode(500)->setBody($this->render($section, [
            'errors' => ['operation' => $this->text('operationFailed')],
        ]));
    }

    /** @return array<string, string> */
    private function texts(): array
    {
        $keys = [
            'heading',
            'search',
            'module',
            'account',
            'event',
            'message',
            'statusLabel',
            'date',
            'email',
            'subject',
            'template',
            'save',
            'mailQueue',
            'mailQueueDescription',
            'mailQueueType',
            'mailQueueState',
            'mailQueueAttempts',
            'mailQueueAvailableAt',
            'mailQueueMessage',
            'mailQueuePasswordRecovery',
            'mailQueuePending',
            'mailQueueScheduled',
            'mailQueueProcessing',
            'mailQueueFailed',
            'mailQueueRetry',
            'mailQueueDiscard',
            'mailQueueRetryConfirmTitle',
            'mailQueueRetryConfirmText',
            'mailQueueDiscardConfirmTitle',
            'mailQueueDiscardConfirmText',
            'cacheFiles',
            'cacheSize',
            'clearCache',
            'activeVisitors',
            'lastSeen',
            'purgeExpired',
            'createBackup',
            'download',
            'restore',
            'delete',
            'actions',
            'previous',
            'next',
            'noEntries',
            'visitorStatistics',
            'monthly',
            'daily',
            'visits',
            'updatesTitle',
            'updateChecking',
            'updateOpen',
            'updateCurrentVersion',
            'updateLatestVersion',
            'updateStatusLabel',
            'updateCheckedAt',
            'updateCheckFailed',
            'runtimeInformation',
            'phpVersion',
            'codeIgniterVersion',
            'smartyVersion',
            'phpSapi',
            'webServer',
            'operatingSystem',
            'memoryLimit',
            'uploadLimit',
            'postLimit',
            'executionTimeLimit',
            'unknown',
            'phpDevelopmentServer',
            'unlimited',
            'seconds',
        ];

        return array_combine($keys, array_map(fn (string $key): string => $this->text($key), $keys));
    }

    /** @return list<array<string, int|string|bool>> */
    private function mailQueueRows(): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $rows = [];
        foreach ($this->mailQueue->summaries() as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }

            $failed = is_string($row['failed_at'] ?? null)
                && $row['failed_at'] !== '';
            $processing = !$failed
                && is_string($row['lease_expires_at'] ?? null)
                && $row['lease_expires_at'] >= $now;
            $scheduled = !$failed
                && !$processing
                && is_string($row['available_at'] ?? null)
                && $row['available_at'] > $now;
            $state = match (true) {
                $failed => 'mailQueueFailed',
                $processing => 'mailQueueProcessing',
                $scheduled => 'mailQueueScheduled',
                default => 'mailQueuePending',
            };
            $stateClass = match (true) {
                $failed => 'danger',
                $processing => 'info',
                $scheduled => 'warning',
                default => 'primary',
            };
            $type = match ((string) ($row['type'] ?? '')) {
                'password_recovery' => 'mailQueuePasswordRecovery',
                default => 'mailQueueMessage',
            };
            $rows[] = [
                'id' => $id,
                'type' => $this->text($type),
                'state' => $this->text($state),
                'stateClass' => $stateClass,
                'attempts' => (int) ($row['attempts'] ?? 0),
                'createdAt' => (string) ($row['created_at'] ?? ''),
                'availableAt' => $failed
                    ? '—'
                    : (string) ($row['available_at'] ?? ''),
                'failed' => $failed,
                'retryUrl' => site_url('admin/email/queue/' . $id . '/retry'),
                'discardUrl' => site_url('admin/email/queue/' . $id . '/discard'),
            ];
        }

        return $rows;
    }

    private function text(string $key): string
    {
        return (string) lang('Admin.' . $key);
    }

    /**
     * @param array<string, string> $information
     * @return list<array{label: string, value: string}>
     */
    private function runtimeInformation(array $information): array
    {
        $information['webServer'] = match ($information['webServer']) {
            'php-development' => $this->text('phpDevelopmentServer'),
            '' => $this->text('unknown'),
            default => $information['webServer'],
        };
        $information['executionTimeLimit'] = match ($information['executionTimeLimit']) {
            '' => $this->text('unknown'),
            '0' => $this->text('unlimited'),
            default => sprintf($this->text('seconds'), (int) $information['executionTimeLimit']),
        };

        $rows = [];
        foreach ($information as $key => $value) {
            $rows[] = [
                'label' => $this->text($key),
                'value' => $value !== '' ? $value : $this->text('unknown'),
            ];
        }

        return $rows;
    }
}
