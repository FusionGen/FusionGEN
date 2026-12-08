<?php

namespace Modules\Page\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Security\CmsHtmlSanitizer;
use Modules\Admin\Services\AdminPageRenderer;
use Modules\Page\Infrastructure\PageAccessRepository;
use Modules\Page\Infrastructure\PageRepository;
use Psr\Log\LoggerInterface;

/** Native CI4 administration for custom pages and group-based access. */
final class PageAdminController extends Controller
{
    /** @var array<string, string> */
    private const LOCALES = ['en', 'de', 'es', 'fr', 'no', 'ro', 'se', 'ru', 'zh', 'ko'];

    private PageRepository $pages;
    private PageAccessRepository $access;
    private AdminPageRenderer $renderer;
    private BaseConnection $db;
    private CmsHtmlSanitizer $sanitizer;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->db = db_connect();
        $this->pages = new PageRepository($this->db, service('fusionDataCache'));
        $configuration = config(\Config\FusionGen::class);
        $this->access = new PageAccessRepository(
            $this->db,
            $configuration->guestGroupId,
            $configuration->playerGroupId,
            config(\Config\Owner::class)->accountId,
        );
        $this->renderer = module_service('admin', 'pageRenderer');
        $this->sanitizer = service('cmsHtmlSanitizer');
    }

    public function index(): string
    {
        $pages = array_map(fn (array $page): array => [
            'id' => (int) $page['id'],
            'identifier' => (string) $page['identifier'],
            'title' => $this->pages->localizedTitle((string) $page['name'], $this->request->getLocale()),
            'restricted' => trim((string) ($page['permission'] ?? '')) !== '',
            'editUrl' => site_url('page/admin/' . $page['id']),
            'publicUrl' => site_url('page/' . $page['identifier']),
        ], $this->pages->allForAdministration());

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'admin_index.tpl', [
            'pages' => $pages,
            'hasPages' => $pages !== [],
            'createUrl' => site_url('page/admin/new'),
            'text' => $this->text(),
        ], title: (string) $this->text('adminHeading'), locale: $this->request->getLocale());
    }

    public function createForm(): string
    {
        return $this->renderForm($this->emptyPage(), site_url('page/admin'), $this->text('createTitle'));
    }

    public function create(): ResponseInterface|string
    {
        $input = $this->input();
        if (!$this->validateData($input, $this->rules())) {
            return $this->response->setStatusCode(422)->setBody($this->renderForm($input, site_url('page/admin'), $this->text('createTitle'), $this->validator->getErrors()));
        }
        $access = $this->accessIds($input);
        if ($access === null) {
            return $this->response->setStatusCode(422)->setBody($this->renderForm($input, site_url('page/admin'), $this->text('createTitle'), ['access_group_ids' => $this->text('restrictedAccess')]));
        }
        if ($this->pages->identifierExists($input['identifier'])) {
            return $this->response->setStatusCode(422)->setBody($this->renderForm($input, site_url('page/admin'), $this->text('createTitle'), ['identifier' => $this->text('identifierUsed')]));
        }

        $this->db->transStart();
        $id = $this->pages->createForAdministration($this->persistenceData($input, ''));
        if ($input['visibility'] === 'restricted') {
            $permission = $this->accessPermission($id, '');
            $this->pages->updateForAdministration($id, ['permission' => $permission]);
            $this->access->replaceGroups($permission, $access);
        }
        $this->db->transComplete();
        if (!$this->db->transStatus()) {
            throw new \RuntimeException((string) lang('Page.saveFailed'));
        }

        return $this->response->redirect(site_url('page/admin/' . $id));
    }

    public function editForm(int $id): string
    {
        $page = $this->pages->findForAdministration($id);
        if ($page === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->renderForm(
            $this->formData($page),
            site_url('page/admin/' . $id),
            $this->text('editTitle'),
            [],
            $id,
            $this->access->groupIdsFor((string) ($page['permission'] ?? '')),
        );
    }

    public function update(int $id): ResponseInterface|string
    {
        $existing = $this->pages->findForAdministration($id);
        if ($existing === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $input = $this->input();
        if (!$this->validateData($input, $this->rules())) {
            return $this->response->setStatusCode(422)->setBody($this->renderForm($input, site_url('page/admin/' . $id), $this->text('editTitle'), $this->validator->getErrors(), $id));
        }
        $access = $this->accessIds($input);
        if ($access === null) {
            return $this->response->setStatusCode(422)->setBody($this->renderForm($input, site_url('page/admin/' . $id), $this->text('editTitle'), ['access_group_ids' => $this->text('restrictedAccess')], $id));
        }
        if ($this->pages->identifierExists($input['identifier'], $id)) {
            return $this->response->setStatusCode(422)->setBody($this->renderForm($input, site_url('page/admin/' . $id), $this->text('editTitle'), ['identifier' => $this->text('identifierUsed')], $id));
        }

        $oldPermission = trim((string) ($existing['permission'] ?? ''));
        $permission = $input['visibility'] === 'restricted'
            ? $this->accessPermission($id, $oldPermission)
            : '';
        $this->db->transStart();
        $this->pages->updateForAdministration($id, $this->persistenceData($input, $permission));
        if ($permission !== '') {
            $this->access->replaceGroups($permission, $access);
        }
        if ($oldPermission !== '' && $oldPermission !== $permission) {
            $this->access->deletePermissionIfUnused($oldPermission);
        }
        $this->db->transComplete();
        if (!$this->db->transStatus()) {
            throw new \RuntimeException((string) lang('Page.saveFailed'));
        }

        return $this->response->redirect(site_url('page/admin/' . $id));
    }

    public function delete(int $id): ResponseInterface|string
    {
        if (!$this->validateData(['confirm' => $this->request->getPost('confirm')], ['confirm' => 'required|in_list[delete]'])) {
            return $this->response->setStatusCode(422)->setBody($this->text('invalidDeletion'));
        }
        $page = $this->pages->findForAdministration($id);
        if ($page === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $permission = trim((string) ($page['permission'] ?? ''));
        $this->db->transStart();
        $this->pages->deleteForAdministration($id);
        $this->access->deletePermissionIfUnused($permission);
        $this->db->transComplete();
        if (!$this->db->transStatus()) {
            throw new \RuntimeException((string) lang('Page.deleteFailed'));
        }

        return $this->response->redirect(site_url('page/admin'));
    }

    /** @return array<string, mixed> */
    private function input(): array
    {
        $input = [
            'identifier' => strtolower(trim((string) $this->request->getPost('identifier'))),
            'visibility' => (string) $this->request->getPost('visibility'),
        ];
        $groupIds = $this->request->getPost('access_group_ids');
        $input['access_group_ids'] = is_array($groupIds)
            ? array_values(array_filter($groupIds, 'is_string'))
            : [];
        foreach (self::LOCALES as $locale) {
            $input['title_' . $locale] = trim((string) $this->request->getPost('title_' . $locale));
            $input['content_' . $locale] = (string) $this->request->getPost('content_' . $locale);
        }

        return $input;
    }

    /** @return array<string, string> */
    private function rules(): array
    {
        $rules = [
            'identifier' => 'required|alpha_numeric|max_length[50]|not_in_list[admin]',
            'visibility' => 'required|in_list[public,restricted]',
        ];
        foreach (self::LOCALES as $locale) {
            $rules['title_' . $locale] = $locale === 'en' ? 'required|min_length[15]|max_length[70]' : 'permit_empty|max_length[70]';
            $rules['content_' . $locale] = $locale === 'en' ? 'required|max_length[65000]' : 'permit_empty|max_length[65000]';
        }

        return $rules;
    }

    /** @param array<string, mixed> $input
     *  @return list<int>|null
     */
    private function accessIds(array $input): ?array
    {
        if ($input['visibility'] === 'public') {
            return [];
        }
        $pieces = $input['access_group_ids'];
        if (!is_array($pieces) || count($pieces) > 100) {
            return null;
        }
        $ids = [];
        foreach ($pieces as $piece) {
            if (!is_string($piece) || !ctype_digit($piece) || (int) $piece <= 0) {
                return null;
            }
            $ids[] = (int) $piece;
        }

        return array_values(array_unique($ids));
    }

    /** @param array<string, mixed>
     *  @return array<string, string>
     */
    private function persistenceData(array $input, string $permission): array
    {
        $titles = [];
        $content = [];
        foreach (self::LOCALES as $locale) {
            $titles[$locale] = $input['title_' . $locale];
            $content[$locale] = $this->sanitizer->sanitize(
                $input['content_' . $locale],
            )->content;
        }

        return [
            'identifier' => $input['identifier'],
            'name' => json_encode($titles, JSON_THROW_ON_ERROR),
            'content' => json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'permission' => $permission,
        ];
    }

    private function accessPermission(int $pageId, string $current): string
    {
        return preg_match('/^[a-z][a-z0-9_]{0,49}$/', $current) === 1
            && $current !== 'native_restricted'
                ? $current
                : 'page_' . $pageId;
    }

    /** @param array<string, mixed>
     *  @return array<string, mixed>
     */
    private function formData(array $page): array
    {
        $titles = json_decode((string) ($page['name'] ?? ''), true);
        $content = json_decode((string) ($page['content'] ?? ''), true);
        $data = [
            'identifier' => (string) $page['identifier'],
            'visibility' => trim((string) ($page['permission'] ?? '')) === '' ? 'public' : 'restricted',
            'access_group_ids' => [],
        ];
        foreach (self::LOCALES as $locale) {
            $data['title_' . $locale] = is_array($titles) && is_string($titles[$locale] ?? null) ? $titles[$locale] : '';
            $localizedContent = is_array($content) && is_string($content[$locale] ?? null)
                ? $content[$locale]
                : '';
            $data['content_' . $locale] = $this->sanitizer->sanitize(
                $localizedContent,
            )->content;
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function emptyPage(): array
    {
        $data = ['identifier' => '', 'visibility' => 'public', 'access_group_ids' => []];
        foreach (self::LOCALES as $locale) {
            $data['title_' . $locale] = '';
            $data['content_' . $locale] = '';
        }

        return $data;
    }

    /** @param array<string, mixed> $page
     *  @param array<string, string> $errors
     *  @param list<int> $access
     */
    private function renderForm(array $page, string $action, string $heading, array $errors = [], ?int $id = null, array $access = []): string
    {
        $translations = [];
        foreach (self::LOCALES as $locale) {
            $translations[] = ['locale' => $locale, 'label' => $this->text('language.' . $locale), 'title' => $page['title_' . $locale], 'content' => $page['content_' . $locale]];
        }
        $page['access_group_ids'] = $access !== [] ? $access : ($page['access_group_ids'] ?? []);
        $selectedGroupIds = array_map('intval', $page['access_group_ids']);
        $groups = array_map(static fn (array $group): array => [
            ...$group,
            'selected' => in_array((int) $group['id'], $selectedGroupIds, true),
        ], $this->access->groups());

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'admin_form.tpl', [
            'heading' => $heading,
            'action' => $action,
            'page' => $page,
            'translations' => $translations,
            'groups' => $groups,
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'isEdit' => $id !== null,
            'deleteUrl' => $id === null ? '' : site_url('page/admin/' . $id . '/delete'),
            'indexUrl' => site_url('page/admin'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'text' => $this->text(),
        ],
            title: $heading,
            locale: $this->request->getLocale(),
            fusionEditor: true,
        );
    }

    /** @return array<string, string>|string */
    private function text(?string $key = null): array|string
    {
        if ($key !== null) {
            return (string) lang('Page.' . $key);
        }

        $keys = ['adminHeading', 'create', 'none', 'identifier', 'title', 'visibility', 'public', 'restricted', 'edit', 'back', 'accessGroups', 'content', 'save', 'delete'];

        return array_combine($keys, array_map(fn (string $item): string => $this->text($item), $keys));
    }
}
