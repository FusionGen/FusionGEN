<?php

namespace Modules\Store\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Authorization\Permission;
use FusionGen\Localization\JsonTranslations;
use FusionGen\Realms\RealmConsoleClient;
use FusionGen\Realms\RealmRegistry;
use FusionGen\Themes\NavigationIconCatalog;
use FusionGen\Wow\ItemIconResolver;
use Modules\Admin\Services\AdminPageRenderer;
use Modules\Store\Infrastructure\StoreCatalogRepository;
use Modules\Store\Services\StoreQueryExecutor;
use Psr\Log\LoggerInterface;
use Throwable;

final class StoreItemAdminController extends Controller
{
    private const LOCALES = ['en', 'fr', 'es', 'ro', 'de'];

    private StoreCatalogRepository $catalogue;
    private RealmRegistry $realms;
    private ItemIconResolver $icons;
    private StoreQueryExecutor $queries;
    private RealmConsoleClient $console;
    private AdminPageRenderer $renderer;
    /** @var array<string, mixed> */
    private array $configuration;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->catalogue = module_service('store', 'catalog');
        $this->realms = service('realmRegistry');
        $this->icons = service('itemIconResolver');
        $this->queries = module_service('store', 'queryExecutor');
        $this->console = module_service('store', 'console');
        $this->renderer = module_service('admin', 'pageRenderer');
        $this->configuration = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Store.php';
    }

    public function index(): string
    {
        $groups = $this->catalogue->groups();
        $groupNames = [];
        foreach ($groups as $group) {
            $groupNames[$group['id']] = $group['title'];
        }
        $realmNames = [];
        foreach ($this->realms->all() as $realm) {
            $realmNames[$realm->id] = $realm->name;
        }
        $items = array_map(static function (array $item) use ($groupNames, $realmNames): array {
            $item['edit_url'] = site_url('store/admin/items/' . $item['id']);
            $item['delete_url'] = site_url('store/admin/items/' . $item['id'] . '/delete');
            $item['group_name'] = $groupNames[$item['group_id']] ?? '—';
            $item['realm_name'] = $realmNames[$item['realm_id']] ?? '—';

            return $item;
        }, $this->catalogue->allItems());
        $groups = array_map(static function (array $group) use ($groupNames): array {
            $group['edit_url'] = site_url('store/admin/groups/' . $group['id']);
            $group['delete_url'] = site_url('store/admin/groups/' . $group['id'] . '/delete');
            $group['icon'] = NavigationIconCatalog::normalize($group['icon'] ?? '');
            $group['iconClass'] = NavigationIconCatalog::cssClass($group['icon']);
            $group['parent_title'] = $groupNames[$group['parent_id']] ?? '—';
            $group['kind'] = (string) lang(
                $group['parent_id'] > 0 ? 'Store.subcategory' : 'Store.category',
            );

            return $group;
        }, $groups);

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'admin_items.tpl', [
            'items' => $items,
            'hasItems' => $items !== [],
            'groups' => $groups,
            'hasGroups' => $groups !== [],
            'newItemUrl' => site_url('store/admin/items/new'),
            'newGroupUrl' => site_url('store/admin/groups/new'),
            'ordersUrl' => site_url('store/admin/orders'),
            'message' => (string) service('session')->getFlashdata('store_admin_message'),
            'error' => (string) service('session')->getFlashdata('store_admin_error'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'text' => $this->text([
                'adminItems', 'adminOrders', 'newItem', 'items', 'categories', 'name', 'type', 'realm',
                'vpPrice', 'dpPrice', 'actions', 'edit', 'delete', 'confirmDelete', 'confirmDeleteGroup', 'noItems',
                'group', 'groupOrder', 'noGroups', 'newGroup', 'parentCategory', 'requestFailed',
            ]),
        ], title: (string) lang('Store.adminItems'), locale: $this->request->getLocale());
    }

    public function createForm(): string
    {
        return $this->form(null);
    }

    public function groupCreateForm(): string
    {
        return $this->groupForm(null);
    }

    public function groupEditForm(int $id): ResponseInterface|string
    {
        $group = $id > 0 ? $this->catalogue->group($id) : null;
        if ($group === null) {
            return $this->response->setStatusCode(404)->setBody((string) lang('Store.groupNotFound'));
        }

        return $this->groupForm($group);
    }

    public function editForm(int $id): ResponseInterface|string
    {
        $item = $id > 0 ? $this->catalogue->item($id) : null;
        if ($item === null) {
            return $this->response->setStatusCode(404)->setBody((string) lang('Store.itemNotFound'));
        }

        return $this->form($item);
    }

    public function create(): ResponseInterface
    {
        $data = $this->itemInput();
        if ($data === null) {
            return $this->failure($this->validationErrors(), site_url('store/admin/items/new'));
        }
        try {
            $this->catalogue->createItem($data);
        } catch (Throwable $exception) {
            log_message('error', 'Store item creation failed: {message}', ['message' => $exception->getMessage()]);

            return $this->failure((string) lang('Store.saveFailed'), site_url('store/admin/items/new'));
        }

        return $this->success('itemCreated');
    }

    public function update(int $id): ResponseInterface
    {
        if ($id <= 0 || $this->catalogue->item($id) === null) {
            return $this->failure((string) lang('Store.itemNotFound'));
        }
        $data = $this->itemInput();
        if ($data === null) {
            return $this->failure($this->validationErrors(), site_url('store/admin/items/' . $id));
        }
        try {
            $this->catalogue->updateItem($id, $data);
        } catch (Throwable $exception) {
            log_message('error', 'Store item update failed: {message}', ['message' => $exception->getMessage()]);

            return $this->failure((string) lang('Store.saveFailed'), site_url('store/admin/items/' . $id));
        }

        return $this->success('itemUpdated');
    }

    public function delete(int $id): ResponseInterface
    {
        $confirm = (string) $this->request->getPost('confirm');
        if (!$this->validateData(['id' => (string) $id, 'confirm' => $confirm], [
            'id' => 'required|is_natural_no_zero',
            'confirm' => 'required|in_list[delete]',
        ])) {
            return $this->failure((string) lang('Store.invalidRequest'));
        }
        if ($this->catalogue->item($id) === null) {
            return $this->failure((string) lang('Store.itemNotFound'));
        }
        try {
            $this->catalogue->deleteItem($id);
        } catch (Throwable $exception) {
            log_message('error', 'Store item deletion failed: {message}', ['message' => $exception->getMessage()]);

            return $this->failure((string) lang('Store.saveFailed'));
        }

        return $this->success('itemDeleted');
    }

    public function createGroup(): ResponseInterface
    {
        $input = $this->groupInput();
        if ($input === null) {
            return $this->failure($this->validationErrors('invalidGroup'), site_url('store/admin/groups/new'));
        }
        try {
            $this->catalogue->createGroup(
                $input['title'],
                $input['icon'],
                $input['order'],
                $input['parent_id'],
            );
        } catch (Throwable $exception) {
            log_message('error', 'Store group creation failed: {message}', ['message' => $exception->getMessage()]);

            return $this->failure((string) lang('Store.saveFailed'), site_url('store/admin/groups/new'));
        }

        return $this->success('groupCreated');
    }

    public function updateGroup(int $id): ResponseInterface
    {
        $input = $this->groupInput($id);
        if ($id <= 0 || $this->catalogue->group($id) === null || $input === null) {
            return $this->failure(
                $input === null ? $this->validationErrors('invalidGroup') : (string) lang('Store.groupNotFound'),
                site_url('store/admin/groups/' . $id),
            );
        }
        try {
            $this->catalogue->updateGroup(
                $id,
                $input['title'],
                $input['icon'],
                $input['order'],
                $input['parent_id'],
            );
        } catch (Throwable $exception) {
            log_message('error', 'Store group update failed: {message}', ['message' => $exception->getMessage()]);

            return $this->failure((string) lang('Store.saveFailed'), site_url('store/admin/groups/' . $id));
        }

        return $this->success('groupUpdated');
    }

    public function deleteGroup(int $id): ResponseInterface
    {
        if (!service('authorization')->isGranted(Permission::fromString('store.remove_items'))) {
            return $this->response->setStatusCode(403)->setBody((string) lang('Security.forbidden'));
        }
        $confirm = (string) $this->request->getPost('confirm');
        if (!$this->validateData(['id' => (string) $id, 'confirm' => $confirm], [
            'id' => 'required|is_natural_no_zero',
            'confirm' => 'required|in_list[delete]',
        ])) {
            return $this->failure((string) lang('Store.invalidRequest'));
        }
        if ($this->catalogue->group($id) === null) {
            return $this->failure((string) lang('Store.groupNotFound'));
        }
        try {
            $this->catalogue->deleteGroup($id);
        } catch (Throwable $exception) {
            log_message('error', 'Store group deletion failed: {message}', ['message' => $exception->getMessage()]);

            return $this->failure((string) lang('Store.saveFailed'));
        }

        return $this->success('groupDeleted');
    }

    /** @return array<string, int|string>|null */
    private function itemInput(): ?array
    {
        $input = [
            'type' => (string) $this->request->getPost('type'),
            'quality' => (string) $this->request->getPost('quality'),
            'realm' => (string) $this->request->getPost('realm'),
            'group' => (string) $this->request->getPost('group'),
            'vp_price' => (string) $this->request->getPost('vp_price'),
            'dp_price' => (string) $this->request->getPost('dp_price'),
            'icon' => trim((string) $this->request->getPost('icon')),
            'item_ids' => trim((string) $this->request->getPost('item_ids')),
            'query' => trim((string) $this->request->getPost('query')),
            'query_database' => match ((string) $this->request->getPost('type')) {
                'query_cms' => 'cms',
                'query_auth' => 'realmd',
                'query_characters' => 'realm',
                default => '',
            },
            'command' => trim((string) $this->request->getPost('command')),
        ];
        foreach (self::LOCALES as $locale) {
            $input['name_' . $locale] = trim((string) $this->request->getPost('name_' . $locale));
            $input['description_' . $locale] = trim((string) $this->request->getPost('description_' . $locale));
        }
        $rules = [
            'type' => 'required|in_list[item,command,query_cms,query_auth,query_characters]',
            'quality' => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[7]',
            'realm' => 'required|is_natural_no_zero|max_length[10]',
            'group' => 'required|is_natural_no_zero|max_length[10]',
            'vp_price' => 'required|is_natural|max_length[10]',
            'dp_price' => 'required|is_natural|max_length[10]',
            'icon' => 'permit_empty|max_length[64]|regex_match[/^[A-Za-z0-9_-]*$/]',
            'item_ids' => 'permit_empty|max_length[550]',
            'query' => 'permit_empty|max_length[16384]',
            'query_database' => 'permit_empty|in_list[cms,realmd,realm]',
            'command' => 'permit_empty|max_length[8192]',
        ];
        foreach (self::LOCALES as $locale) {
            $rules['name_' . $locale] = 'permit_empty|max_length[255]';
            $rules['description_' . $locale] = 'permit_empty|max_length[255]';
        }
        if (!$this->validateData($input, $rules)) {
            return null;
        }
        $realm = $this->realms->find((int) $input['realm']);
        if ($realm === null || $this->catalogue->group((int) $input['group']) === null) {
            return null;
        }
        $vp = (int) $input['vp_price'];
        $dp = (int) $input['dp_price'];
        if ($vp > 2_000_000_000 || $dp > 2_000_000_000) {
            return null;
        }

        $data = [
            'itemid' => '',
            'name' => $this->translations($input, 'name'),
            'quality' => (int) $input['quality'],
            'vp_price' => $vp,
            'dp_price' => $dp,
            'realm' => (int) $input['realm'],
            'description' => $this->translations($input, 'description'),
            'icon' => $input['icon'] !== '' ? $input['icon'] : 'inv_misc_questionmark',
            'group' => (int) $input['group'],
            'query' => '',
            'query_database' => '',
            'query_need_character' => $this->checked('query_need_character'),
            'command' => '',
            'command_need_character' => $this->checked('command_need_character'),
            'require_character_offline' => $this->checked('require_character_offline'),
            'tooltip' => 0,
        ];

        try {
            if ($input['type'] === 'item') {
                if (preg_match('/^[1-9]\d{0,9}(?:,[1-9]\d{0,9}){0,49}$/', $input['item_ids']) !== 1) {
                    return null;
                }
                $ids = array_map('intval', explode(',', $input['item_ids']));
                $data['itemid'] = implode(',', $ids);
                if (count($ids) === 1) {
                    $data['tooltip'] = 1;
                    if ($input['icon'] === '') {
                        try {
                            $data['icon'] = $this->icons->icon($ids[0], $realm->itemDataEdition());
                        } catch (Throwable $exception) {
                            log_message('notice', 'Optional Store item icon lookup failed: {message}', [
                                'message' => $exception->getMessage(),
                            ]);
                        }
                    }
                } elseif ($input['name_en'] === '') {
                    return null;
                }
            } elseif ($input['type'] === 'command') {
                if (!($this->configuration['allow_console_products'] ?? false) || $input['name_en'] === '' || $input['command'] === '') {
                    return null;
                }
                foreach (preg_split('/\r\n|\r|\n/', $input['command']) ?: [] as $command) {
                    if (trim($command) !== '') {
                        $this->console->assertSafeCommand($command);
                    }
                }
                $data['command'] = $input['command'];
                if (str_contains($input['command'], '{CHARACTER}')) {
                    $data['command_need_character'] = 1;
                }
            } else {
                if (!($this->configuration['allow_query_products'] ?? false) || $input['name_en'] === '' || $input['query'] === '') {
                    return null;
                }
                $data['query'] = $this->queries->assertSafeTemplate($input['query']);
                $data['query_database'] = $input['query_database'];
                if (str_contains($input['query'], '{CHARACTER}')) {
                    $data['query_need_character'] = 1;
                }
            }
        } catch (Throwable $exception) {
            log_message('notice', 'Unsafe store product was rejected: {message}', ['message' => $exception->getMessage()]);

            return null;
        }

        return $data;
    }

    /** @return array{title: string, icon: string, order: int, parent_id: int}|null */
    private function groupInput(int $groupId = 0): ?array
    {
        $input = [
            'icon' => trim((string) $this->request->getPost('icon')),
            'order' => (string) $this->request->getPost('order'),
            'parent_id' => (string) $this->request->getPost('parent_id'),
        ];
        foreach (self::LOCALES as $locale) {
            $input['title_' . $locale] = trim((string) $this->request->getPost('title_' . $locale));
        }
        $rules = [
            'icon' => NavigationIconCatalog::validationRule(),
            'order' => 'required|is_natural|less_than_equal_to[999999]',
            'parent_id' => 'permit_empty|is_natural|max_length[10]',
        ];
        foreach (self::LOCALES as $locale) {
            $rules['title_' . $locale] = $locale === 'en'
                ? 'required|max_length[255]'
                : 'permit_empty|max_length[255]';
        }
        if (!$this->validateData($input, $rules)) {
            return null;
        }
        $parentId = (int) $input['parent_id'];
        if ($parentId > 0) {
            $parent = $this->catalogue->group($parentId);
            if (
                $parent === null
                || $parent['parent_id'] > 0
                || $parentId === $groupId
                || ($groupId > 0 && $this->catalogue->hasChildren($groupId))
            ) {
                return null;
            }
        }

        return [
            'title' => $this->translations($input, 'title'),
            'icon' => NavigationIconCatalog::normalize($input['icon']),
            'order' => (int) $input['order'],
            'parent_id' => $parentId,
        ];
    }

    /** @param array<string, mixed>|null $item */
    private function form(?array $item): string
    {
        $isEdit = $item !== null;
        $item ??= [
            'id' => 0, 'type' => 'item', 'item_ids' => '', 'name' => '', 'quality' => 4,
            'vp_price' => 0, 'dp_price' => 0, 'realm_id' => 0, 'description' => '',
            'icon' => '', 'group_id' => 0, 'query' => '', 'query_database' => 'realm',
            'query_need_character' => true, 'command' => '', 'command_need_character' => true,
            'require_character_offline' => false,
        ];
        foreach (['name', 'description'] as $field) {
            foreach (self::LOCALES as $locale) {
                $item[$field . '_' . $locale] = (string) ($item[$field . 'Translations'][$locale] ?? '');
            }
        }
        $item['form_type'] = $item['type'] === 'query'
            ? match ($item['query_database']) {
                'cms' => 'query_cms',
                'realmd' => 'query_auth',
                default => 'query_characters',
            }
            : $item['type'];

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'admin_item_form.tpl', [
            'item' => $item,
            'isEdit' => $isEdit,
            'action' => $isEdit ? site_url('store/admin/items/' . $item['id']) : site_url('store/admin/items'),
            'indexUrl' => site_url('store/admin/items'),
            'groups' => $this->groupOptions(),
            'locales' => self::LOCALES,
            'realms' => array_map(static fn ($realm): array => ['id' => $realm->id, 'name' => $realm->name], $this->realms->all()),
            'message' => (string) service('session')->getFlashdata('store_admin_message'),
            'error' => (string) service('session')->getFlashdata('store_admin_error'),
            'allowCommands' => (bool) ($this->configuration['allow_console_products'] ?? false),
            'allowQueries' => (bool) ($this->configuration['allow_query_products'] ?? false),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'text' => $this->text([
                'newItem', 'editItem', 'back', 'itemType', 'typeItem', 'typeCommand',
                'typeQueryCms', 'typeQueryAuth', 'typeQueryCharacters',
                'name', 'description', 'quality', 'realm', 'group', 'vpPrice', 'dpPrice', 'freePriceHelp', 'icon',
                'itemIds', 'itemIdsHelp', 'command', 'query', 'needsCharacter', 'requireOffline', 'save',
                'poor', 'common', 'uncommon', 'rare', 'epic', 'legendary', 'artifact', 'heirloom',
                'requestFailed',
            ]),
        ], title: (string) lang($isEdit ? 'Store.editItem' : 'Store.newItem'), locale: $this->request->getLocale());
    }

    /** @param array<string, mixed>|null $group */
    private function groupForm(?array $group): string
    {
        $isEdit = $group !== null;
        $group ??= [
            'id' => 0,
            'parent_id' => 0,
            'titleTranslations' => [],
            'icon' => '',
            'order' => 0,
        ];
        foreach (self::LOCALES as $locale) {
            $group['title_' . $locale] = (string) ($group['titleTranslations'][$locale] ?? '');
        }
        $group['iconClass'] = NavigationIconCatalog::cssClass((string) $group['icon']);

        $categories = array_values(array_filter(
            $this->catalogue->groups(),
            static fn (array $candidate): bool => $candidate['parent_id'] === 0
                && $candidate['id'] !== $group['id'],
        ));

        return $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'admin_group_form.tpl',
            [
                'group' => $group,
                'isEdit' => $isEdit,
                'action' => $isEdit
                    ? site_url('store/admin/groups/' . $group['id'])
                    : site_url('store/admin/groups'),
                'indexUrl' => site_url('store/admin/items'),
                'categories' => $categories,
                'groupIcons' => NavigationIconCatalog::all(),
                'locales' => self::LOCALES,
                'message' => (string) service('session')->getFlashdata('store_admin_message'),
                'error' => (string) service('session')->getFlashdata('store_admin_error'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => $this->text([
                    'newGroup', 'editGroup', 'back', 'groupName', 'groupIcon', 'chooseIcon',
                    'searchIcons', 'noIcon', 'closeIconPicker', 'groupOrder', 'parentCategory',
                    'topLevelCategory', 'save', 'requestFailed',
                ]),
            ],
            title: (string) lang($isEdit ? 'Store.editGroup' : 'Store.newGroup'),
            locale: $this->request->getLocale(),
        );
    }

    /** @return list<array<string, mixed>> */
    private function groupOptions(): array
    {
        $groups = $this->catalogue->groups();
        $names = [];
        foreach ($groups as $group) {
            $names[$group['id']] = $group['title'];
        }
        foreach ($groups as &$group) {
            $group['option_title'] = $group['parent_id'] > 0
                ? ($names[$group['parent_id']] ?? '') . ' — ' . $group['title']
                : $group['title'];
        }
        unset($group);

        return $groups;
    }

    private function checked(string $name): int
    {
        return (string) $this->request->getPost($name) === '1' ? 1 : 0;
    }

    /** @param array<string, int|string> $input */
    private function translations(array $input, string $field): string
    {
        $translations = [];
        foreach (self::LOCALES as $locale) {
            $value = trim((string) ($input[$field . '_' . $locale] ?? ''));
            if ($value !== '') {
                $translations[$locale] = $value;
            }
        }

        return JsonTranslations::encode($translations);
    }

    private function success(string $key): ResponseInterface
    {
        $message = (string) lang('Store.' . $key);
        $url = site_url('store/admin/items');
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'ok' => true,
                'message' => $message,
                'redirect' => $url,
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }
        service('session')->setFlashdata('store_admin_message', $message);

        return $this->response->redirect($url);
    }

    private function failure(string $message, ?string $url = null): ResponseInterface
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok' => false,
                'message' => $message,
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }
        service('session')->setFlashdata('store_admin_error', $message);

        return $this->response->redirect($url ?? site_url('store/admin/items'));
    }

    private function validationErrors(string $fallback = 'invalidItem'): string
    {
        $errors = $this->validator?->getErrors() ?? [];

        return $errors === [] ? (string) lang('Store.' . $fallback) : implode(' ', $errors);
    }

    /** @param list<string> $keys
     *  @return array<string, string>
     */
    private function text(array $keys): array
    {
        return array_combine($keys, array_map(static fn (string $key): string => (string) lang('Store.' . $key), $keys));
    }
}
