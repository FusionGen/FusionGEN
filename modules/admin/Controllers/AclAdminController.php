<?php

declare(strict_types=1);

namespace Modules\Admin\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Admin\Infrastructure\AdminAclRepository;
use Modules\Admin\Services\AdminPageRenderer;
use Psr\Log\LoggerInterface;
use Throwable;

/** Native administration for permission groups and their members. */
final class AclAdminController extends Controller
{
    private AdminAclRepository $acl;
    private AdminPageRenderer $renderer;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $configuration = config(\Config\FusionGen::class);
        $this->acl = new AdminAclRepository(
            db_connect(),
            service('moduleDiscovery'),
            $configuration->guestGroupId,
            $configuration->playerGroupId,
        );
        $this->renderer = module_service('admin', 'pageRenderer');
    }

    public function index(): string
    {
        return $this->renderIndex();
    }

    public function newGroup(): string
    {
        return $this->renderGroupForm();
    }

    public function editGroup(int $id): string
    {
        return $this->renderGroupForm($this->group($id));
    }

    public function saveGroup(): ResponseInterface|string
    {
        $input = [
            'id' => trim((string) $this->request->getPost('id')),
            'name' => trim((string) $this->request->getPost('name')),
            'color' => strtoupper(trim((string) $this->request->getPost('color'))),
            'description' => trim((string) $this->request->getPost('description')),
        ];
        if (!$this->validateData($input, [
            'id' => 'permit_empty|is_natural_no_zero|less_than_equal_to[2147483647]',
            'name' => [
                'required',
                'max_length[255]',
                'regex_match[/^(?!account:).+$/i]',
                'is_unique[acl_groups.name,id,{id}]',
            ],
            'color' => 'permit_empty|regex_match[/^#[0-9A-F]{6}$/]',
            'description' => 'permit_empty|max_length[255]',
        ])) {
            return $this->response->setStatusCode(422)->setBody(
                $this->renderGroupForm($input, $this->validator->getErrors()),
            );
        }

        if ($input['id'] !== '') {
            $group = $this->group((int) $input['id']);
            if ($this->acl->isImmutableGroup((int) $input['id'])) {
                return $this->immutableGroup($group);
            }
        }

        try {
            $id = $this->acl->saveGroup($input['id'] === '' ? null : (int) $input['id'], [
                'name' => $input['name'],
                'color' => $input['color'],
                'description' => $input['description'],
            ]);
        } catch (Throwable $exception) {
            return $this->groupFailure($input, $exception);
        }

        return $this->saved($id);
    }

    public function deleteGroup(int $id): ResponseInterface|string
    {
        $this->group($id);
        if ($this->acl->isProtectedGroup($id)) {
            return $this->response->setStatusCode(422)->setBody(
                $this->renderIndex(['group' => $this->text('protectedGroup')]),
            );
        }

        if (!$this->validateData(
            ['confirm' => $this->request->getPost('confirm')],
            ['confirm' => 'required|in_list[delete]'],
        )) {
            return $this->response->setStatusCode(422)->setBody(
                $this->renderIndex($this->validator->getErrors()),
            );
        }
        try {
            $this->acl->deleteGroup($id);
        } catch (Throwable $exception) {
            return $this->indexFailure($exception);
        }

        service('session')->setFlashdata('admin_acl_message', $this->text('saved'));

        return $this->response->redirect(site_url('admin/acl'));
    }

    public function savePermissions(int $groupId): ResponseInterface|string
    {
        $group = $this->group($groupId);
        if ($this->acl->isImmutableGroup($groupId)) {
            return $this->immutableGroup($group);
        }
        $permissions = $this->request->getPost('permissions');
        $permissions = is_array($permissions)
            ? array_values(array_filter($permissions, 'is_string'))
            : [];
        if (!$this->validateData(
            ['permissions' => implode(',', $permissions)],
            ['permissions' => 'permit_empty|max_length[30000]'],
        )) {
            return $this->response->setStatusCode(422)->setBody(
                $this->renderGroupForm(
                    $group,
                    $this->validator->getErrors(),
                    $permissions,
                ),
            );
        }
        foreach ($permissions as $permission) {
            if (
                preg_match(
                    '/^[a-z][a-z0-9_-]{0,79}\.(?:[a-z][A-Za-z0-9_-]{0,49}|[1-9][0-9]{0,9})$/D',
                    $permission,
                ) !== 1
            ) {
                return $this->response->setStatusCode(422)->setBody(
                    $this->renderGroupForm(
                        $group,
                        ['permissions' => $this->text('invalidPermission')],
                        $permissions,
                    ),
                );
            }
        }

        try {
            $this->acl->replaceGroupPermissions($groupId, $permissions);
        } catch (Throwable $exception) {
            return $this->groupFailure($group, $exception);
        }

        return $this->saved($groupId);
    }

    public function addMember(int $groupId): ResponseInterface|string
    {
        $group = $this->group($groupId);
        if ($this->acl->isImmutableGroup($groupId)) {
            return $this->immutableGroup($group);
        }
        $input = ['account_id' => trim((string) $this->request->getPost('account_id'))];
        if (!$this->validateData($input, [
            'account_id' => 'required|is_natural_no_zero|less_than_equal_to[4294967295]',
        ])) {
            return $this->response->setStatusCode(422)->setBody(
                $this->renderGroupForm($group, $this->validator->getErrors()),
            );
        }
        try {
            $this->acl->addMember($groupId, (int) $input['account_id']);
        } catch (Throwable $exception) {
            return $this->groupFailure($group, $exception);
        }

        return $this->saved($groupId);
    }

    public function removeMember(int $groupId, int $accountId): ResponseInterface|string
    {
        $group = $this->group($groupId);
        if ($this->acl->isImmutableGroup($groupId)) {
            return $this->immutableGroup($group);
        }
        if (!$this->validateData(
            [
                'account_id' => (string) $accountId,
                'confirm' => $this->request->getPost('confirm'),
            ],
            [
                'account_id' => 'required|is_natural_no_zero|less_than_equal_to[4294967295]',
                'confirm' => 'required|in_list[delete]',
            ],
        )) {
            return $this->response->setStatusCode(422)->setBody(
                $this->renderGroupForm($group, $this->validator->getErrors()),
            );
        }
        try {
            $this->acl->removeMember($groupId, $accountId);
        } catch (Throwable $exception) {
            return $this->groupFailure($group, $exception);
        }

        return $this->saved($groupId);
    }

    /** @param array<string, string> $errors */
    private function renderIndex(array $errors = []): string
    {
        $groups = $this->acl->groups();
        foreach ($groups as &$group) {
            $id = (int) $group['id'];
            $group['editUrl'] = site_url('admin/acl/groups/' . $id . '/edit');
            $group['deleteUrl'] = site_url('admin/acl/groups/' . $id . '/delete');
            $group['canDelete'] = !$this->acl->isProtectedGroup($id);
        }
        unset($group);
        $message = (string) service('session')->getFlashdata('admin_acl_message');

        return $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'acl_index.tpl',
            [
                'groups' => $groups,
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'message' => $message,
                'hasMessage' => $message !== '',
                'newGroupUrl' => site_url('admin/acl/groups/new'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => $this->texts(),
            ],
            title: $this->text('aclTitle'),
            locale: $this->request->getLocale(),
        );
    }

    /**
     * @param array<string, mixed> $group
     * @param array<string, string> $errors
     * @param list<string> $submittedPermissions
     */
    private function renderGroupForm(
        array $group = [],
        array $errors = [],
        array $submittedPermissions = [],
    ): string {
        $id = (int) ($group['id'] ?? 0);
        $permissionGroups = [];
        foreach ($this->acl->permissions($this->request->getLocale()) as $permission) {
            $permissionGroups[(string) $permission['module']][] = $permission;
        }
        ksort($permissionGroups);
        $assignments = $id > 0
            ? ($this->acl->groupAssignments()[(string) $id] ?? [])
            : [];
        if ($submittedPermissions !== []) {
            $assignments = array_fill_keys($submittedPermissions, true);
        }

        return $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'acl_group_form.tpl',
            [
                'group' => $group,
                'isEditing' => $id > 0,
                'isImmutable' => $id > 0 && $this->acl->isImmutableGroup($id),
                'permissionGroups' => $permissionGroups,
                'assignments' => $assignments,
                'members' => $id > 0 ? $this->acl->members($id) : [],
                'groupAction' => site_url('admin/acl/groups'),
                'permissionsAction' => site_url('admin/acl/groups/' . $id . '/permissions'),
                'memberAction' => site_url('admin/acl/groups/' . $id . '/members'),
                'backUrl' => site_url('admin/acl'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'text' => $this->texts(),
            ],
            title: $id > 0 ? $this->text('edit') : $this->text('create'),
            locale: $this->request->getLocale(),
        );
    }

    /** @return array<string, mixed> */
    private function group(int $id): array
    {
        foreach ($this->acl->groups() as $group) {
            if ((int) ($group['id'] ?? 0) === $id) {
                return $group;
            }
        }

        throw PageNotFoundException::forPageNotFound();
    }

    private function saved(int $groupId): ResponseInterface
    {
        service('session')->setFlashdata('admin_acl_message', $this->text('saved'));

        return $this->response->redirect(site_url('admin/acl/groups/' . $groupId . '/edit'));
    }

    /** @param array<string, mixed> $group */
    private function groupFailure(array $group, Throwable $exception): ResponseInterface|string
    {
        log_message('error', 'ACL group administration failed: {message}', [
            'message' => $exception->getMessage(),
        ]);

        return $this->response->setStatusCode(500)->setBody(
            $this->renderGroupForm($group, ['acl' => $this->text('operationFailed')]),
        );
    }

    private function indexFailure(Throwable $exception): ResponseInterface|string
    {
        log_message('error', 'ACL administration failed: {message}', [
            'message' => $exception->getMessage(),
        ]);

        return $this->response->setStatusCode(500)->setBody(
            $this->renderIndex(['acl' => $this->text('operationFailed')]),
        );
    }

    /** @return array<string, string> */
    private function texts(): array
    {
        $keys = [
            'aclHeading',
            'groups',
            'members',
            'name',
            'color',
            'description',
            'permissions',
            'create',
            'edit',
            'save',
            'delete',
            'back',
            'accountId',
            'addMember',
            'actions',
            'noEntries',
            'protectedGroup',
            'immutableGroup',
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

    /** @param array<string, mixed> $group */
    private function immutableGroup(array $group): ResponseInterface|string
    {
        return $this->response->setStatusCode(422)->setBody(
            $this->renderGroupForm(
                $group,
                ['group' => $this->text('immutableGroup')],
            ),
        );
    }
}
