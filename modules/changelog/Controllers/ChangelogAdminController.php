<?php

declare(strict_types=1);

namespace Modules\Changelog\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Authorization\Permission;
use FusionGen\Identity\IdentityService;
use FusionGen\Localization\JsonTranslations;
use Modules\Admin\Services\AdminPageRenderer;
use Modules\Changelog\Infrastructure\ChangelogRepository;
use Psr\Log\LoggerInterface;

final class ChangelogAdminController extends Controller
{
    private const LOCALES = ['en', 'fr', 'es', 'ro', 'de'];

    private ChangelogRepository $changes;
    private IdentityService $identity;
    private AdminPageRenderer $renderer;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->changes = new ChangelogRepository(db_connect(), service('fusionDataCache'));
        $this->identity = service('identity');
        $this->renderer = module_service('admin', 'pageRenderer');
    }

    public function index(): string
    {
        $categories = $this->changes->categories();
        $changes = array_map(static function (array $change): array {
            return $change + [
                'displayDate' => gmdate('Y-m-d', (int) $change['time']),
                'editUrl' => site_url('changelog/admin/changes/' . (int) $change['change_id'] . '/edit'),
                'deleteUrl' => site_url('changelog/admin/changes/' . (int) $change['change_id'] . '/delete'),
            ];
        }, $this->changes->all());
        $categories = array_map(static fn (array $category): array => $category + [
            'editUrl' => site_url('changelog/admin/categories/' . (int) $category['id'] . '/edit'),
            'deleteUrl' => site_url('changelog/admin/categories/' . (int) $category['id'] . '/delete'),
            'deletable' => true,
        ], $categories);

        return $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'admin_index.tpl',
            [
                'categories' => $categories,
                'changes' => $changes,
                'hasCategories' => $categories !== [],
                'hasChanges' => $changes !== [],
                'canAddCategory' => $this->can('add_category'),
                'canEditCategory' => $this->can('edit_category'),
                'canDeleteCategory' => $this->can('delete_category'),
                'canAddChange' => $this->can('add_change'),
                'canEditChange' => $this->can('edit_change'),
                'canDeleteChange' => $this->can('delete_change'),
                'categoryCreateUrl' => site_url('changelog/admin/categories/new'),
                'changeCreateUrl' => site_url('changelog/admin/changes/new'),
                'message' => (string) service('session')->getFlashdata('changelog_admin_message'),
                'error' => (string) service('session')->getFlashdata('changelog_admin_error'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'locale' => $this->request->getLocale(),
                'text' => $this->text(),
            ],
            title: (string) lang('Changelog.adminTitle'),
            locale: $this->request->getLocale(),
        );
    }

    public function categoryCreateForm(): string
    {
        return $this->categoryForm();
    }

    public function categoryEditForm(int $id): string
    {
        $category = $this->changes->category($id);
        if ($category === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->categoryForm($category);
    }

    public function changeCreateForm(): string
    {
        return $this->changeForm();
    }

    public function changeEditForm(int $id): string
    {
        $change = $this->changes->change($id);
        if ($change === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $this->changeForm($change);
    }

    public function createCategory(): ResponseInterface|string
    {
        $input = $this->localizedInput('name');
        if (!$this->validateData($input, $this->localizedRules('name', 50))) {
            return $this->invalid('invalidCategory', site_url('changelog/admin/categories/new'));
        }
        $this->changes->createCategory($this->translations($input, 'name'));

        return $this->redirect('categoryCreated');
    }

    public function updateCategory(int $id): ResponseInterface|string
    {
        $this->requireCategory($id);
        $input = $this->localizedInput('name');
        if (!$this->validateData($input, $this->localizedRules('name', 50))) {
            return $this->invalid('invalidCategory', site_url('changelog/admin/categories/' . $id . '/edit'));
        }
        $this->changes->updateCategory($id, $this->translations($input, 'name'));

        return $this->redirect('categoryUpdated');
    }

    public function deleteCategory(int $id): ResponseInterface|string
    {
        $this->requireCategory($id);
        if (!$this->confirmed()) {
            return $this->invalid('invalidDeletion');
        }
        if (!$this->changes->deleteCategory($id)) {
            return $this->invalid('protectedCategory');
        }

        return $this->redirect('categoryDeleted');
    }

    public function createChange(): ResponseInterface|string
    {
        $input = $this->changeInput();
        if (
            !$this->validateData($input, $this->changeRules())
            || !$this->changes->categoryExists((int) $input['category'])
        ) {
            return $this->invalid('invalidChange', site_url('changelog/admin/changes/new'));
        }
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->setStatusCode(403)->setBody((string) lang('Security.forbidden'));
        }
        $this->changes->createChange(
            (int) $input['category'],
            $this->translations($input, 'message'),
            $principal->nickname,
        );

        return $this->redirect('changeCreated');
    }

    public function updateChange(int $id): ResponseInterface|string
    {
        $this->requireChange($id);
        $input = $this->changeInput();
        if (
            !$this->validateData($input, $this->changeRules())
            || !$this->changes->categoryExists((int) $input['category'])
        ) {
            return $this->invalid('invalidChange', site_url('changelog/admin/changes/' . $id . '/edit'));
        }
        $this->changes->updateChange(
            $id,
            (int) $input['category'],
            $this->translations($input, 'message'),
        );

        return $this->redirect('changeUpdated');
    }

    public function deleteChange(int $id): ResponseInterface|string
    {
        $this->requireChange($id);
        if (!$this->confirmed()) {
            return $this->invalid('invalidDeletion');
        }
        $this->changes->deleteChange($id);

        return $this->redirect('changeDeleted');
    }

    /** @return array<string, string> */
    private function changeInput(): array
    {
        return ['category' => (string) $this->request->getPost('category')]
            + $this->localizedInput('message');
    }

    /** @return array<string, string> */
    private function changeRules(): array
    {
        return ['category' => 'required|is_natural_no_zero']
            + $this->localizedRules('message', 65000);
    }

    private function confirmed(): bool
    {
        return $this->validateData(
            ['confirm' => $this->request->getPost('confirm')],
            ['confirm' => 'required|in_list[delete]'],
        );
    }

    private function requireCategory(int $id): void
    {
        if (!$this->changes->categoryExists($id)) {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    private function requireChange(int $id): void
    {
        if (!$this->changes->changeExists($id)) {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    private function invalid(string $key, ?string $redirect = null): ResponseInterface
    {
        service('session')->setFlashdata('changelog_admin_error', (string) lang('Changelog.' . $key));

        return $this->response->redirect($redirect ?? site_url('changelog/admin'));
    }

    private function redirect(string $message): ResponseInterface
    {
        service('session')->setFlashdata('changelog_admin_message', (string) lang('Changelog.' . $message));

        return $this->response->redirect(site_url('changelog/admin'));
    }

    private function can(string $permission): bool
    {
        return service('authorization')->isGranted(new Permission('changelog', $permission));
    }

    /** @return array<string, string> */
    private function localizedInput(string $field): array
    {
        $input = [];
        foreach (self::LOCALES as $locale) {
            $input[$field . '_' . $locale] = trim((string) $this->request->getPost($field . '_' . $locale));
        }

        return $input;
    }

    /** @return array<string, string> */
    private function localizedRules(string $field, int $maximum): array
    {
        $rules = [];
        foreach (self::LOCALES as $locale) {
            $rules[$field . '_' . $locale] = ($locale === 'en' ? 'required' : 'permit_empty')
                . '|max_length[' . $maximum . ']';
        }

        return $rules;
    }

    /** @param array<string, string> $input
     *  @return array<string, string>
     */
    private function translations(array $input, string $field): array
    {
        $translations = [];
        foreach (self::LOCALES as $locale) {
            if ($input[$field . '_' . $locale] !== '') {
                $translations[$locale] = $input[$field . '_' . $locale];
            }
        }

        return $translations;
    }

    /** @return list<array{locale: string, label: string, value: string}> */
    private function formTranslations(string $document): array
    {
        $values = JsonTranslations::decode($document);

        return array_map(static fn (string $locale): array => [
            'locale' => $locale,
            'label' => (string) lang('Installer.language_' . $locale),
            'value' => $values[$locale] ?? '',
        ], self::LOCALES);
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'adminTitle', 'categories', 'changes', 'categoryName', 'changeMessage', 'author', 'date',
            'add',
            'edit',
            'delete',
            'actions',
            'confirmDelete',
            'newCategory',
            'newChange',
            'noCategories',
            'noChanges',
        ];

        return array_combine(
            $keys,
            array_map(static fn (string $key): string => (string) lang('Changelog.' . $key), $keys),
        );
    }

    /** @param array<string, mixed> $category */
    private function categoryForm(array $category = []): string
    {
        $id = (int) ($category['id'] ?? 0);

        return $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'admin_category_form.tpl',
            [
                'isEditing' => $id > 0,
                'translations' => $this->formTranslations(
                    (string) ($category['name_i18n'] ?? $category['typeName'] ?? ''),
                ),
                'action' => $id > 0
                    ? site_url('changelog/admin/categories/' . $id)
                    : site_url('changelog/admin/categories'),
                'indexUrl' => site_url('changelog/admin'),
                'error' => (string) service('session')->getFlashdata('changelog_admin_error'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => $this->formText(),
            ],
            title: (string) lang($id > 0 ? 'Changelog.editCategory' : 'Changelog.newCategory'),
            locale: $this->request->getLocale(),
        );
    }

    /** @param array<string, mixed> $change */
    private function changeForm(array $change = []): string
    {
        $id = (int) ($change['change_id'] ?? 0);

        return $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'admin_change_form.tpl',
            [
                'isEditing' => $id > 0,
                'categoryId' => (int) ($change['type'] ?? 0),
                'translations' => $this->formTranslations(
                    (string) ($change['message_i18n'] ?? $change['changelog'] ?? ''),
                ),
                'categories' => $this->changes->categories(),
                'action' => $id > 0
                    ? site_url('changelog/admin/changes/' . $id)
                    : site_url('changelog/admin/changes'),
                'indexUrl' => site_url('changelog/admin'),
                'error' => (string) service('session')->getFlashdata('changelog_admin_error'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => $this->formText(),
            ],
            title: (string) lang($id > 0 ? 'Changelog.editChange' : 'Changelog.newChange'),
            locale: $this->request->getLocale(),
        );
    }

    /** @return array<string, string> */
    private function formText(): array
    {
        $keys = [
            'newCategory', 'editCategory', 'newChange', 'editChange', 'categoryName',
            'changeMessage', 'save', 'backToOverview',
        ];

        return array_combine($keys, array_map(
            static fn (string $key): string => (string) lang('Changelog.' . $key),
            $keys,
        ));
    }
}
