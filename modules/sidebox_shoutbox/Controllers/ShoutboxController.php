<?php

declare(strict_types=1);

namespace Modules\SideboxShoutbox\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Audit\CmsAuditLogger;
use FusionGen\Authorization\Permission;
use FusionGen\Identity\IdentityService;
use FusionGen\Identity\Principal;
use FusionGen\Sideboxes\SideboxRenderer;
use Modules\SideboxShoutbox\Infrastructure\ShoutboxRepository;
use Modules\SideboxShoutbox\Infrastructure\ShoutboxSettings;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

/** Serves public shout pages and CSRF-protected authenticated mutations. */
final class ShoutboxController extends Controller
{
    private IdentityService $identity;
    private ShoutboxRepository $shouts;
    private ShoutboxSettings $settings;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->identity = service('identity');
        $shouts = module_service('sidebox_shoutbox', 'shouts');
        $settings = module_service('sidebox_shoutbox', 'settings');
        if (!$shouts instanceof ShoutboxRepository || !$settings instanceof ShoutboxSettings) {
            throw new RuntimeException('The shoutbox services are invalid.');
        }
        $this->shouts = $shouts;
        $this->settings = $settings;
    }

    public function messages(): ResponseInterface
    {
        $placementProblem = $this->placementProblem();
        if ($placementProblem !== null) {
            return $placementProblem;
        }

        if (!$this->throttle(
            'read',
            $this->settings->readRateLimit,
            $this->settings->readRateWindow,
        )) {
            return $this->rateLimited();
        }

        $input = ['before' => trim((string) $this->request->getGet('before'))];
        if (!$this->validateData($input, [
            'before' => 'permit_empty|max_length[10]|is_natural_no_zero',
        ])) {
            return $this->error(422, 'messageInvalid');
        }
        $before = $input['before'] === '' ? null : $this->positiveId($input['before']);
        if ($input['before'] !== '' && $before === null) {
            return $this->error(422, 'messageInvalid');
        }

        try {
            $page = $this->shouts->page($this->settings->shoutsPerPage, $before);
        } catch (Throwable $exception) {
            $this->logFailure('read', $exception);

            return $this->error(503, 'unavailable');
        }
        $principal = $this->identity->current();

        return $this->json(200, [
            'status' => 'success',
            'messages' => $page['messages'],
            'hasOlder' => $page['hasOlder'],
            'nextBefore' => $page['nextBefore'],
            'authenticated' => $principal !== null,
            'canPost' => $principal !== null && $this->can('shout'),
            'canDelete' => $principal !== null && $this->can('removeShout'),
            'now' => time(),
            'limit' => $this->settings->shoutsPerPage,
        ]);
    }

    public function submit(): ResponseInterface
    {
        $placementProblem = $this->placementProblem();
        if ($placementProblem !== null) {
            return $placementProblem;
        }

        $principal = $this->identity->current();
        if (!$principal instanceof Principal || !$this->can('shout')) {
            return $this->error(403, 'messageInvalid');
        }
        if (!$this->throttle(
            'post:' . $principal->accountId,
            $this->settings->postRateLimit,
            $this->settings->postRateWindow,
        )) {
            return $this->rateLimited();
        }

        $input = ['message' => trim((string) $this->request->getPost('message'))];
        if (!$this->validateData($input, [
            'message' => 'required|max_length[' . ShoutboxRepository::MAX_MESSAGE_LENGTH . ']',
        ])) {
            return $this->error(422, 'messageInvalid');
        }

        try {
            $id = $this->shouts->insert(
                $principal->accountId,
                $input['message'],
                $this->can('shoutAsStaff'),
            );
        } catch (Throwable $exception) {
            $this->logFailure('submit', $exception);

            return $this->error(503, 'unavailable');
        }

        return $this->json(201, [
            'status' => 'success',
            'message' => (string) lang('SideboxShoutbox.messageSaved'),
            'shoutId' => $id,
        ]);
    }

    public function delete(int $id): ResponseInterface
    {
        $placementProblem = $this->placementProblem();
        if ($placementProblem !== null) {
            return $placementProblem;
        }

        if (!$this->can('removeShout')) {
            return $this->error(403, 'deleteFailed');
        }
        $input = ['confirm' => (string) $this->request->getPost('confirm')];
        if (
            $id <= 0
            || !$this->validateData($input, ['confirm' => 'required|in_list[delete]'])
        ) {
            return $this->error(422, 'deleteFailed');
        }

        try {
            $shout = $this->shouts->remove($id);
            if ($shout === null) {
                return $this->error(404, 'deleteFailed');
            }
            $this->auditDelete($id, (int) ($shout['author'] ?? 0));
        } catch (Throwable $exception) {
            $this->logFailure('delete', $exception);

            return $this->error(503, 'deleteFailed');
        }

        return $this->json(200, [
            'status' => 'success',
            'message' => (string) lang('SideboxShoutbox.messageDeleted'),
        ]);
    }

    private function can(string $permission): bool
    {
        return service('authorization')->isGranted(
            new Permission('sidebox_shoutbox', $permission),
        );
    }

    private function throttle(string $scope, int $capacity, int $window): bool
    {
        $key = 'sidebox_shoutbox_' . hash(
            'sha256',
            $scope . '|' . $this->request->getIPAddress(),
        );

        return service('throttler')->check($key, $capacity, $window);
    }

    private function rateLimited(): ResponseInterface
    {
        $retryAfter = max(1, service('throttler')->getTokenTime());

        return $this->json(429, [
            'status' => 'rate_limited',
            'message' => (string) lang('SideboxShoutbox.rateLimited'),
            'retryAfter' => $retryAfter,
        ])->setHeader('Retry-After', (string) $retryAfter);
    }

    private function positiveId(string $value): ?int
    {
        if (preg_match('/^[1-9][0-9]{0,9}$/', $value) !== 1) {
            return null;
        }
        $id = (int) $value;

        return $id <= 2_147_483_647 ? $id : null;
    }

    /** @param array<string, mixed> $payload */
    private function json(int $statusCode, array $payload): ResponseInterface
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setJSON($payload + [
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
    }

    private function error(int $statusCode, string $key): ResponseInterface
    {
        return $this->json($statusCode, [
            'status' => 'error',
            'message' => (string) lang('SideboxShoutbox.' . $key),
        ]);
    }

    private function auditDelete(int $shoutId, int $authorId): void
    {
        try {
            /** @var CmsAuditLogger $audit */
            $audit = service('cmsAuditLogger');
            $principal = $this->identity->current();
            $audit->record(
                'sidebox_shoutbox',
                'moderation',
                'delete',
                'Deleted shout',
                ['shout_id' => $shoutId, 'author_id' => max(0, $authorId)],
                userId: $principal?->accountId ?? 0,
                ip: $this->request->getIPAddress(),
            );
        } catch (Throwable $exception) {
            log_message('warning', 'Shout deletion audit failed: {type}', [
                'type' => $exception::class,
            ]);
        }
    }

    private function logFailure(string $operation, Throwable $exception): void
    {
        log_message('error', 'Shoutbox {operation} failed: {type}', [
            'operation' => $operation,
            'type' => $exception::class,
        ]);
    }

    private function placementProblem(): ?ResponseInterface
    {
        $input = ['placement' => (string) $this->request->getGet('placement')];
        if (!$this->validateData($input, [
            'placement' => 'required|is_natural_no_zero|less_than_equal_to[2147483647]',
        ])) {
            return $this->error(400, 'unavailable');
        }
        $sideboxes = service('sideboxRenderer');
        if (
            !$sideboxes instanceof SideboxRenderer
            || !$sideboxes->canViewPlacement(
                (int) $input['placement'],
                'shoutbox',
                $this->request->getLocale(),
            )
        ) {
            return $this->error(404, 'unavailable');
        }

        return null;
    }
}
