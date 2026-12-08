<?php

declare(strict_types=1);

namespace Modules\Admin\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Updates\GitHubReleaseChecker;
use FusionGen\Updates\InstalledRelease;
use FusionGen\Updates\UpdateFilesystemPreflight;
use FusionGen\Updates\UpdateInstaller;
use Modules\Admin\Services\AdminPageRenderer;
use Psr\Log\LoggerInterface;
use Throwable;

/** Displays the trusted release channel and performs explicit update checks. */
final class UpdateAdminController extends Controller
{
    private AdminPageRenderer $renderer;
    private GitHubReleaseChecker $checker;
    private InstalledRelease $installed;
    private UpdateFilesystemPreflight $preflight;
    private UpdateInstaller $installer;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void
    {
        parent::initController($request, $response, $logger);
        $this->renderer = module_service('admin', 'pageRenderer');
        $this->checker = module_service('admin', 'releaseChecker');
        $this->installed = module_service('admin', 'installedRelease');
        $this->preflight = module_service('admin', 'updatePreflight');
        $this->installer = module_service('admin', 'updateInstaller');
    }

    public function index(): string
    {
        return $this->render($this->checker->status());
    }

    public function preflight(): ResponseInterface
    {
        $this->releaseSessionLock();
        try {
            $preflight = $this->localizedPreflight($this->preflight->inspect());
        } catch (Throwable $exception) {
            log_message('error', 'FusionGEN update preflight failed: {type}', [
                'type' => $exception::class,
            ]);

            return $this->jsonError(
                $this->text('updatePreflightLoadFailed'),
                503,
            );
        }

        return $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setJSON([
                'preflight' => $preflight,
                'labels' => [
                    'ready' => $this->text('updatePreflightReady'),
                    'blocked' => $this->text('updatePreflightBlocked'),
                    'platform' => $this->text('updatePlatform'),
                    'processUser' => $this->text('updateProcessUser'),
                    'protectedConfigs' => $this->text('updateProtectedConfigs'),
                    'path' => $this->text('updatePath'),
                    'problem' => $this->text('updateProblem'),
                    'issuesTruncated' => $this->text('updateIssuesTruncated'),
                ],
            ]);
    }

    public function check(): ResponseInterface|string
    {
        if (!$this->validateData(
            ['confirm' => $this->request->getPost('confirm')],
            ['confirm' => 'required|in_list[check]'],
        )) {
            if ($this->request->isAJAX()) {
                return $this->jsonError(
                    $this->text('updateCheckInvalid'),
                    422,
                );
            }

            return $this->response
                ->setStatusCode(422)
                ->setBody($this->render(
                    $this->checker->status(),
                    ['check' => $this->text('updateCheckInvalid')],
                ));
        }

        $this->releaseSessionLock();
        try {
            $status = $this->checker->check(true);
            $message = ($status['status'] ?? null) === 'failed'
                ? (($status['failure'] ?? '') === 'no_release'
                    ? $this->text('updateNoPublishedRelease')
                    : $this->text('updateCheckFailed'))
                : $this->text('updateCheckCompleted');
            if (!$this->request->isAJAX()) {
                service('session')->setFlashdata('admin_update_message', $message);
            }
            $this->audit('check', (string) ($status['status'] ?? 'failed'));
        } catch (Throwable $exception) {
            log_message('error', 'Manual FusionGEN update check failed: {type}', [
                'type' => $exception::class,
            ]);

            if ($this->request->isAJAX()) {
                return $this->jsonError(
                    $this->text('updateCheckFailed'),
                    503,
                );
            }

            return $this->response
                ->setStatusCode(503)
                ->setBody($this->render(
                    $this->checker->status(),
                    ['check' => $this->text('updateCheckFailed')],
                ));
        }

        if ($this->request->isAJAX()) {
            return $this->jsonStatus($status, $message);
        }

        return $this->response->redirect(site_url('admin/updates'));
    }

    public function dashboardStatus(): ResponseInterface
    {
        if (!$this->validateData(
            ['confirm' => $this->request->getPost('confirm')],
            ['confirm' => 'required|in_list[dashboard]'],
        )) {
            return $this->jsonError(
                $this->text('updateCheckInvalid'),
                422,
            );
        }

        $this->releaseSessionLock();
        try {
            $status = $this->checker->check();
        } catch (Throwable $exception) {
            log_message('warning', 'Dashboard update status check failed: {type}', [
                'type' => $exception::class,
            ]);

            return $this->jsonError(
                $this->text('updateCheckFailed'),
                503,
            );
        }

        return $this->jsonStatus($status);
    }

    public function install(): ResponseInterface|string
    {
        $input = [
            'confirm' => $this->request->getPost('confirm'),
            'version' => $this->request->getPost('version'),
        ];
        if (!$this->validateData($input, [
            'confirm' => 'required|in_list[install]',
            'version' => 'required|regex_match[/^[0-9]+\.[0-9]+\.[0-9]+$/]',
        ])) {
            return $this->response
                ->setStatusCode(422)
                ->setBody($this->render(
                    $this->checker->status(),
                    ['install' => $this->text('updateInstallInvalid')],
                ));
        }

        try {
            $result = $this->installer->install((string) $input['version']);
            service('session')->setFlashdata(
                'admin_update_message',
                sprintf($this->text('updateInstalled'), $result['version']),
            );
            $this->audit('install', $result['version']);
        } catch (Throwable $exception) {
            log_message('error', 'FusionGEN update installation failed: {type}', [
                'type' => $exception::class,
            ]);

            return $this->response
                ->setStatusCode(503)
                ->setBody($this->render(
                    $this->checker->status(),
                    ['install' => $this->text('updateInstallFailed')],
                ));
        }

        return $this->response->redirect(site_url('admin/updates'));
    }

    /**
     * @param array<string, mixed> $status
     * @param array<string, string> $errors
     */
    private function render(array $status, array $errors = []): string
    {
        $statusName = is_string($status['status'] ?? null)
            ? $status['status']
            : 'never';
        if (!in_array($statusName, ['never', 'current', 'available', 'failed'], true)) {
            $statusName = 'never';
        }
        $message = (string) service('session')->getFlashdata('admin_update_message');
        $trustConfigured = $this->installer->hasTrustRoot();
        $canInstall = $statusName === 'available'
            && $trustConfigured;

        return $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'update_index.tpl',
            [
                'installed' => [
                    'version' => $this->installed->version,
                    'channel' => $this->text('updateChannelStable'),
                    'repository' => $this->installed->repository
                        . ($this->installed->branch !== '' ? ' (' . $this->installed->branch . ')' : ''),
                    'databaseMigration' => $this->installed->databaseMigration,
                    'php' => $this->installed->phpConstraint,
                    'codeIgniter' => $this->installed->codeIgniterVersion,
                ],
                'updateStatus' => [
                    'name' => $statusName,
                    'label' => $this->statusLabel($status, $statusName),
                    'remoteVersion' => is_string($status['remoteVersion'] ?? null)
                        ? $status['remoteVersion']
                        : '',
                    'releaseUrl' => is_string($status['releaseUrl'] ?? null)
                        ? $status['releaseUrl']
                        : '',
                    'checkedAt' => $this->date((int) ($status['checkedAt'] ?? 0)),
                    'lastSuccessfulCheckAt' => $this->date(
                        (int) ($status['lastSuccessfulCheckAt'] ?? 0),
                    ),
                ],
                'preflightUrl' => site_url('admin/updates/preflight'),
                'checkUrl' => site_url('admin/updates/check'),
                'installUrl' => site_url('admin/updates/install'),
                'canInstall' => $canInstall,
                'trustConfigured' => $trustConfigured,
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'message' => $message,
                'hasMessage' => $message !== '',
                'text' => $this->texts(),
            ],
            title: $this->text('updatesTitle'),
            locale: $this->request->getLocale(),
        );
    }

    private function date(int $timestamp): string
    {
        return $timestamp > 0 && $timestamp <= 2_147_483_647
            ? date('Y-m-d H:i:s T', $timestamp)
            : $this->text('updateNeverChecked');
    }

    /** @param array<string, mixed> $status */
    private function jsonStatus(array $status, string $message = ''): ResponseInterface
    {
        $statusName = is_string($status['status'] ?? null)
            ? $status['status']
            : 'never';
        if (!in_array($statusName, ['never', 'current', 'available', 'failed'], true)) {
            $statusName = 'never';
        }

        return $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setJSON([
                'status' => $statusName,
                'statusLabel' => $this->statusLabel($status, $statusName),
                'localVersion' => $this->installed->version,
                'remoteVersion' => is_string($status['remoteVersion'] ?? null)
                    ? $status['remoteVersion']
                    : '',
                'releaseUrl' => is_string($status['releaseUrl'] ?? null)
                    ? $status['releaseUrl']
                    : '',
                'checkedAt' => $this->date((int) ($status['checkedAt'] ?? 0)),
                'lastSuccessfulCheckAt' => $this->date(
                    (int) ($status['lastSuccessfulCheckAt'] ?? 0),
                ),
                'message' => $message,
                'csrfHash' => csrf_hash(),
            ]);
    }

    private function statusLabel(array $status, string $statusName): string
    {
        return $this->text(
            $statusName === 'failed' && ($status['failure'] ?? '') === 'no_release'
                ? 'updateNoPublishedRelease'
                : 'updateStatus' . ucfirst($statusName),
        );
    }

    private function jsonError(string $message, int $statusCode): ResponseInterface
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setHeader('Cache-Control', 'no-store')
            ->setJSON([
                'message' => $message,
                'csrfHash' => csrf_hash(),
            ]);
    }

    private function reasonKey(string $reason): string
    {
        return match ($reason) {
            'missing' => 'Missing',
            'not_readable' => 'NotReadable',
            'not_writable' => 'NotWritable',
            'not_traversable' => 'NotTraversable',
            'symlink' => 'Symlink',
            default => 'InspectionFailed',
        };
    }

    /**
     * @param array<string, mixed> $preflight
     * @return array{
     *   ready: bool,
     *   platform: string,
     *   processUser: string,
     *   issueCount: int,
     *   issues: list<array{path: string, reason: string}>,
     *   issuesTruncated: bool,
     *   protectedCount: int
     * }
     */
    private function localizedPreflight(array $preflight): array
    {
        $issues = [];
        $rawIssues = is_array($preflight['issues'] ?? null)
            ? $preflight['issues']
            : [];
        foreach ($rawIssues as $issue) {
            if (!is_array($issue)) {
                continue;
            }
            $reason = is_string($issue['reason'] ?? null)
                ? $issue['reason']
                : 'inspection_failed';
            $issues[] = [
                'path' => is_string($issue['path'] ?? null) ? $issue['path'] : '',
                'reason' => $this->text('updateIssue' . $this->reasonKey($reason)),
            ];
        }

        return [
            'ready' => ($preflight['ready'] ?? false) === true,
            'platform' => is_string($preflight['platform'] ?? null)
                ? $preflight['platform']
                : PHP_OS_FAMILY,
            'processUser' => is_string($preflight['processUser'] ?? null)
                ? $preflight['processUser']
                : 'unknown',
            'issueCount' => is_int($preflight['issueCount'] ?? null)
                ? max(0, $preflight['issueCount'])
                : count($issues),
            'issues' => $issues,
            'issuesTruncated' => ($preflight['issuesTruncated'] ?? false) === true,
            'protectedCount' => is_int($preflight['protectedCount'] ?? null)
                ? max(0, $preflight['protectedCount'])
                : 0,
        ];
    }

    /** @return array<string, string> */
    private function texts(): array
    {
        $keys = [
            'updatesTitle',
            'updateCurrentVersion',
            'updateLatestVersion',
            'updateStatusLabel',
            'updateChannel',
            'updateRepository',
            'updateDatabaseMigration',
            'updatePhpRequirement',
            'updateCodeIgniterVersion',
            'updateCheckedAt',
            'updateLastSuccessfulCheck',
            'updateCheckNow',
            'updateCheckFailed',
            'updateReleasePage',
            'updatePreflightTitle',
            'updatePreflightLoading',
            'updatePreflightLoadFailed',
            'updatePreflightReady',
            'updatePreflightBlocked',
            'updatePlatform',
            'updateProcessUser',
            'updatePath',
            'updateProblem',
            'updateIssuesTruncated',
            'updateProtectedConfigs',
            'updateInstallUnavailable',
            'updateSigningKeyMissing',
            'updateInstallNow',
            'updateInstallWarning',
        ];

        return array_combine(
            $keys,
            array_map(fn (string $key): string => $this->text($key), $keys),
        );
    }

    private function text(string $key): string
    {
        return (string) lang('Admin.' . $key);
    }

    private function audit(string $event, string $status): void
    {
        try {
            service('cmsAuditLogger')->record(
                'admin',
                'updates',
                $event,
                'FusionGEN update check completed.',
                ['status' => $status],
            );
        } catch (Throwable $exception) {
            log_message('warning', 'FusionGEN update-check audit failed: {type}', [
                'type' => $exception::class,
            ]);
        }
    }

    private function releaseSessionLock(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }
}
