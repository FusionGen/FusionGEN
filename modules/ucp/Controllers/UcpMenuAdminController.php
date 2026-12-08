<?php

declare(strict_types=1);

namespace Modules\Ucp\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Localization\JsonTranslations;
use FusionGen\Themes\NavigationIconCatalog;
use Modules\Admin\Services\AdminPageRenderer;
use Modules\Ucp\Infrastructure\UcpNavigationRepository;
use Psr\Log\LoggerInterface;
use Throwable;

/** Manages the dynamic UCP navigation from the ACP. */
final class UcpMenuAdminController extends Controller
{
    private const LOCALES = ['en', 'fr', 'es', 'ro', 'de'];

    private UcpNavigationRepository $navigation;
    private AdminPageRenderer $renderer;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->navigation = module_service('ucp', 'navigation');
        $this->renderer = module_service('admin', 'pageRenderer');
    }

    public function index(): string
    {
        return $this->render(showList: true);
    }

    public function createForm(): string
    {
        return $this->render(formRow: [], showForm: true);
    }

    public function editForm(int $id): string
    {
        $row = $this->navigation->find($id);
        if ($row === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->render(formRow: $row, showForm: true);
    }

    public function save(): ResponseInterface|string
    {
        $input = $this->localizedInput('name')
            + $this->localizedInput('description')
            + [
                'id' => trim((string) $this->request->getPost('id')),
                'link' => trim((string) $this->request->getPost('link')),
                'icon' => trim((string) $this->request->getPost('icon')),
                'group' => trim((string) $this->request->getPost('group')),
                'permission' => trim((string) $this->request->getPost('permission')),
                'enabled' => trim((string) $this->request->getPost('enabled')),
            ];
        $rules = $this->localizedRules('name')
            + $this->localizedRules('description', false, 500)
            + [
                'id' => 'permit_empty|is_natural_no_zero',
                'link' => 'required|max_length[2048]'
                    . '|regex_match[#^(?:https://[^\\s]+|[A-Za-z0-9][A-Za-z0-9_/?=&%.~-]*)$#]',
                'icon' => NavigationIconCatalog::validationRule(),
                'group' => 'required|is_natural_no_zero|less_than_equal_to[255]',
                'permission' => 'permit_empty|max_length[161]'
                    . '|regex_match[/^[a-z][a-z0-9_-]{0,79}\.[a-z][A-Za-z0-9_-]{0,79}$/]',
                'enabled' => 'required|in_list[0,1]',
            ];
        if (!$this->validateData($input, $rules)) {
            return $this->invalid($this->validator->getErrors(), $input);
        }

        $permission = $input['permission'];
        $permissions = $this->permissionOptions();
        if ($permission !== '' && !array_key_exists($permission, $permissions)) {
            return $this->invalid(['permission' => $this->text('ucpMenuInvalidPermission')], $input);
        }
        if (!$this->validLink($input['link'])) {
            return $this->invalid(['link' => $this->text('ucpMenuInvalidLink')], $input);
        }

        [$permissionModule, $permissionName] = $permission === ''
            ? ['', '']
            : explode('.', $permission, 2);
        try {
            $this->navigation->save($input['id'] === '' ? null : (int) $input['id'], [
                'name' => $this->localizedJson($input, 'name'),
                'description' => $this->localizedJson($input, 'description'),
                'link' => $this->normalizeLink($input['link']),
                'icon' => NavigationIconCatalog::normalize($input['icon']),
                'group' => (int) $input['group'],
                'permission' => $permissionName,
                'permissionModule' => $permissionModule,
                'enabled' => (int) $input['enabled'],
            ]);
        } catch (Throwable $exception) {
            return $this->failure($exception, $input);
        }

        return $this->saved();
    }

    public function delete(int $id): ResponseInterface|string
    {
        if (!$this->validateData(
            ['confirm' => $this->request->getPost('confirm')],
            ['confirm' => 'required|in_list[delete]'],
        )) {
            return $this->invalid($this->validator->getErrors());
        }

        try {
            $this->navigation->delete($id);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->saved();
    }

    public function move(int $id): ResponseInterface|string
    {
        $input = ['direction' => trim((string) $this->request->getPost('direction'))];
        if (!$this->validateData($input, ['direction' => 'required|in_list[up,down]'])) {
            return $this->invalid($this->validator->getErrors());
        }

        try {
            $this->navigation->move($id, $input['direction']);
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }

        return $this->saved();
    }

    /** @param array<string, string> $errors */
    private function render(
        array $errors = [],
        ?array $formRow = null,
        bool $showList = false,
        bool $showForm = false,
    ): string
    {
        $rows = $showList ? $this->navigation->all() : [];
        foreach ($rows as &$row) {
            foreach (['name', 'description'] as $field) {
                $translations = JsonTranslations::decode((string) ($row[$field] ?? ''));
                foreach (self::LOCALES as $locale) {
                    $row[$field . '_' . $locale] = (string) ($translations[$locale] ?? '');
                }
            }
            $row['icon'] = NavigationIconCatalog::normalize($row['icon'] ?? '');
            $row['permissionId'] = $this->permissionId($row);
            $row['editUrl'] = site_url('admin/ucp-menu/' . (int) $row['id'] . '/edit');
            $row['deleteUrl'] = site_url('admin/ucp-menu/' . (int) $row['id'] . '/delete');
            $row['moveUrl'] = site_url('admin/ucp-menu/' . (int) $row['id'] . '/move');
        }
        unset($row);

        $formRow ??= [];
        if ($formRow !== []) {
            foreach (['name', 'description'] as $field) {
                if (isset($formRow[$field]) && !isset($formRow[$field . '_en'])) {
                    $translations = JsonTranslations::decode((string) $formRow[$field]);
                    foreach (self::LOCALES as $locale) {
                        $formRow[$field . '_' . $locale] = (string) ($translations[$locale] ?? '');
                    }
                }
            }
            $formRow['icon'] = NavigationIconCatalog::normalize($formRow['icon'] ?? '');
            if (isset($formRow['permissionId'])) {
                $formRow['permissionId'] = (string) $formRow['permissionId'];
            } elseif (isset($formRow['permission']) && str_contains((string) $formRow['permission'], '.')) {
                $formRow['permissionId'] = (string) $formRow['permission'];
            } else {
                $formRow['permissionId'] = $this->permissionId($formRow);
            }
        }
        $message = (string) service('session')->getFlashdata('ucp_menu_message');

        return $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'ucp_menu_admin.tpl',
            [
                'rows' => $rows,
                'hasRows' => $rows !== [],
                'formRow' => $formRow,
                'isEditing' => (int) ($formRow['id'] ?? 0) > 0,
                'locales' => self::LOCALES,
                'menuIcons' => NavigationIconCatalog::all(),
                'permissionOptions' => $this->permissionOptions(),
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'message' => $message,
                'hasMessage' => $message !== '',
                'showList' => $showList,
                'showForm' => $showForm,
                'createUrl' => site_url('admin/ucp-menu/new'),
                'saveUrl' => site_url('admin/ucp-menu'),
                'cancelUrl' => site_url('admin/ucp-menu'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => $this->texts(),
            ],
            title: $this->text('ucpMenuTitle'),
            locale: $this->request->getLocale(),
        );
    }

    /** @return array<string, string> */
    private function permissionOptions(): array
    {
        $options = [];
        foreach (service('moduleRuntimeRegistry')->enabled() as $module) {
            $slug = $module['slug'];
            foreach (($module['manifest']['permissions'] ?? []) as $permission => $metadata) {
                $id = $slug . '.' . $permission;
                $description = is_array($metadata)
                    ? (string) lang((string) ($metadata['description'] ?? ''))
                    : '';
                $options[$id] = $description === '' ? $id : $id . ' — ' . $description;
            }
        }
        ksort($options);

        return $options;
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
    private function localizedRules(string $field, bool $requiredEnglish = true, int $maximum = 255): array
    {
        $rules = [];
        foreach (self::LOCALES as $locale) {
            $rules[$field . '_' . $locale] = $locale === 'en' && $requiredEnglish
                ? 'required|max_length[' . $maximum . ']'
                : 'permit_empty|max_length[' . $maximum . ']';
        }

        return $rules;
    }

    /** @param array<string, string> $input */
    private function localizedJson(array $input, string $field): string
    {
        $translations = [];
        foreach (self::LOCALES as $locale) {
            $value = $input[$field . '_' . $locale];
            if ($value !== '') {
                $translations[$locale] = $value;
            }
        }

        return JsonTranslations::encode($translations);
    }

    private function validLink(string $link): bool
    {
        if (!str_starts_with($link, 'https://')) {
            return !str_contains($link, '..')
                && !str_contains($link, '//')
                && preg_match('#^[A-Za-z0-9][A-Za-z0-9_/?=&%.~-]*$#', $link) === 1;
        }

        $parts = parse_url($link);

        return filter_var($link, FILTER_VALIDATE_URL) !== false
            && is_array($parts)
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && is_string($parts['host'] ?? null)
            && ($parts['host'] ?? '') !== ''
            && !isset($parts['user'])
            && !isset($parts['pass']);
    }

    private function normalizeLink(string $link): string
    {
        return str_starts_with($link, 'https://') ? $link : ltrim($link, '/');
    }

    /** @param array<string, mixed> $row */
    private function permissionId(array $row): string
    {
        $module = trim((string) ($row['permissionModule'] ?? ''));
        $permission = trim((string) ($row['permission'] ?? ''));

        return $module === '' || $permission === '' ? '' : $module . '.' . $permission;
    }

    /** @return array<string, string> */
    private function texts(): array
    {
        $keys = [
            'ucpMenuTitle',
            'ucpMenuDescription',
            'ucpMenuCreate',
            'ucpMenuEdit',
            'ucpMenuSaved',
            'ucpMenuName',
            'ucpMenuItemDescription',
            'ucpMenuLink',
            'ucpMenuGroup',
            'ucpMenuPermission',
            'ucpMenuPublic',
            'ucpMenuEnabled',
            'ucpMenuDisabled',
            'ucpMenuStatus',
            'ucpMenuActions',
            'ucpMenuNoEntries',
            'ucpMenuEnglishRequired',
            'ucpMenuIcon',
            'ucpMenuChooseIcon',
            'ucpMenuSearchIcons',
            'ucpMenuNoIcon',
            'ucpMenuCloseIconPicker',
            'save',
            'delete',
            'moveUp',
            'moveDown',
            'cancel',
        ];

        return array_combine(
            $keys,
            array_map(fn (string $key): string => $this->text($key), $keys),
        );
    }

    /** @param array<string, string> $errors */
    private function invalid(array $errors, array $formRow = []): ResponseInterface|string
    {
        $formFailure = $formRow !== [];

        return $this->response->setStatusCode(422)->setBody(
            $this->render(
                $errors,
                $formRow,
                showList: !$formFailure,
                showForm: $formFailure,
            ),
        );
    }

    private function failure(Throwable $exception, array $formRow = []): ResponseInterface|string
    {
        log_message('error', 'UCP navigation operation failed: {message}', [
            'message' => $exception->getMessage(),
        ]);

        $formFailure = $formRow !== [];

        return $this->response->setStatusCode(500)->setBody(
            $this->render(
                ['ucpMenu' => $this->text('ucpMenuOperationFailed')],
                $formRow,
                showList: !$formFailure,
                showForm: $formFailure,
            ),
        );
    }

    private function saved(): ResponseInterface
    {
        service('session')->setFlashdata('ucp_menu_message', $this->text('ucpMenuSaved'));

        return $this->response->redirect(site_url('admin/ucp-menu'));
    }

    private function text(string $key): string
    {
        return (string) lang('Ucp.' . $key);
    }
}
