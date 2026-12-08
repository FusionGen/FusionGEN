<?php

namespace Modules\Admin\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Localization\JsonTranslations;
use FusionGen\Security\CmsHtmlSanitizer;
use FusionGen\Themes\NavigationIconCatalog;
use Modules\Admin\Infrastructure\AdminContentRepository;
use Modules\Admin\Services\AdminPageRenderer;
use Psr\Log\LoggerInterface;
use Throwable;

/** Native content administration for navigation, sideboxes and slides. */
final class ContentAdminController extends Controller
{
    private const LOCALES = ['en', 'fr', 'es', 'ro', 'de'];

    private AdminContentRepository $content;
    private AdminPageRenderer $renderer;
    private CmsHtmlSanitizer $sanitizer;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->content = new AdminContentRepository(
            db_connect(),
            service('fusionDataCache'),
        );
        $this->renderer = module_service('admin', 'pageRenderer');
        $this->sanitizer = service('cmsHtmlSanitizer');
    }

    public function menu(): string
    {
        return $this->render('menu');
    }

    public function newMenu(): string
    {
        return $this->render('menu', [], []);
    }

    public function editMenu(int $id): string
    {
        return $this->render('menu', [], $this->row('menu', $id));
    }

    public function saveMenu(): ResponseInterface|string
    {
        $input = $this->localizedInput('name') + [
            'id' => trim((string) $this->request->getPost('id')),
            'link' => trim((string) $this->request->getPost('link')),
            'icon' => trim((string) $this->request->getPost('icon')),
            'side' => trim((string) $this->request->getPost('side')),
            'kind' => trim((string) $this->request->getPost('kind')),
            'dropdown_id' => trim((string) $this->request->getPost('dropdown_id')),
            'restricted' => trim((string) $this->request->getPost('restricted')),
        ];
        if ($input['kind'] === 'dropdown') {
            $input['link'] = '#';
        }
        if (!$this->validateData($input, $this->localizedRules('name') + [
            'id' => 'permit_empty|is_natural_no_zero',
            'link' => 'required|max_length[2048]|regex_match[/^(?:#|https?:\/\/[^\s]+|[A-Za-z0-9][A-Za-z0-9_\/?.=&%~-]*)$/]',
            'icon' => NavigationIconCatalog::validationRule(),
            'side' => 'required|in_list[top,side,bottom]',
            'kind' => 'required|in_list[link,dropdown]',
            'dropdown_id' => 'permit_empty|is_natural_no_zero',
            'restricted' => 'required|in_list[0,1]',
        ])) {
            return $this->invalid('menu', $input);
        }

        $menuId = $this->optionalId($input['id']);
        $parentId = $this->optionalId($input['dropdown_id']);
        $parent = $parentId === null ? null : $this->menuDropdown($parentId);
        if (
            ($input['kind'] === 'dropdown' && $parentId !== null)
            || ($parentId !== null && ($parent === null || $menuId === $parentId))
        ) {
            return $this->invalidWithErrors(
                'menu',
                ['dropdown_id' => $this->text('invalidMenuParent')],
                $input,
            );
        }
        if (
            $menuId !== null
            && $input['kind'] !== 'dropdown'
            && $this->menuHasChildren($menuId)
        ) {
            return $this->invalidWithErrors(
                'menu',
                ['kind' => $this->text('menuHasChildren')],
                $input,
            );
        }
        if ($input['kind'] === 'dropdown') {
            $input['side'] = 'top';
        } elseif ($parent !== null) {
            $input['side'] = (string) $parent['side'];
        }

        return $this->persist('menu', function () use ($input): void {
            $this->content->saveMenu($this->optionalId($input['id']), [
                'name' => $this->localizedJson($input, 'name'),
                'icon' => NavigationIconCatalog::normalize($input['icon']),
                'link' => $input['kind'] === 'dropdown' ? '#' : $input['link'],
                'side' => $input['side'],
                'lrd' => $input['kind'] === 'dropdown' ? 'D' : 'L',
                'dropdown_id' => $input['dropdown_id'] === '' ? null : (int) $input['dropdown_id'],
            ], $input['restricted'] === '1');
        }, $input);
    }

    public function deleteMenu(int $id): ResponseInterface|string
    {
        return $this->delete('menu', fn () => $this->content->deleteMenu($id));
    }

    public function sideboxes(): string
    {
        return $this->render('sideboxes');
    }

    public function newSidebox(): string
    {
        return $this->render('sideboxes', [], []);
    }

    public function editSidebox(int $id): string
    {
        return $this->render('sideboxes', [], $this->row('sideboxes', $id));
    }

    public function saveSidebox(): ResponseInterface|string
    {
        $input = $this->localizedInput('title') + $this->localizedInput('content') + [
            'id' => trim((string) $this->request->getPost('id')),
            'type' => trim((string) $this->request->getPost('type')),
            'restricted' => trim((string) $this->request->getPost('restricted')),
        ];
        if (!$this->validateData($input, $this->localizedRules('title') + [
            'id' => 'permit_empty|is_natural_no_zero',
            'type' => 'required|max_length[49]|regex_match[/^[a-z][a-z0-9_]{0,48}$/]',
            'restricted' => 'required|in_list[0,1]',
        ] + $this->localizedRules('content', false, 65000))) {
            return $this->invalid('sideboxes', $input);
        }

        return $this->persist('sideboxes', function () use ($input): void {
            $this->content->saveSidebox($this->optionalId($input['id']), [
                'type' => $input['type'],
                'displayName' => $this->localizedJson($input, 'title'),
            ], $this->sanitizedLocalizedJson($input, 'content'), $input['restricted'] === '1');
        }, $input);
    }

    public function deleteSidebox(int $id): ResponseInterface|string
    {
        return $this->delete('sideboxes', fn () => $this->content->deleteSidebox($id));
    }

    public function slides(): string
    {
        return $this->render('slides');
    }

    public function newSlide(): string
    {
        return $this->render('slides', [], []);
    }

    public function editSlide(int $id): string
    {
        return $this->render('slides', [], $this->row('slides', $id));
    }

    public function saveSlide(): ResponseInterface|string
    {
        $input = [
            'id' => trim((string) $this->request->getPost('id')),
            'image' => trim((string) $this->request->getPost('image')),
            'link' => trim((string) $this->request->getPost('link')),
        ];
        foreach (['header', 'body', 'footer'] as $field) {
            $input += $this->localizedInput($field);
        }
        $rules = [
            'id' => 'permit_empty|is_natural_no_zero',
            'image' => 'permit_empty|max_length[2048]|regex_match[/^(?:\{image_path\}[A-Za-z0-9_\/.-]+|https?:\/\/[^\s]+)?$/]',
            'link' => 'permit_empty|max_length[2048]|regex_match[/^(?:#|https?:\/\/[^\s]+|[A-Za-z0-9][A-Za-z0-9_\/?=&%.-]*)?$/]',
        ];
        foreach (['header', 'body', 'footer'] as $field) {
            $rules += $this->localizedRules($field, false, 255);
        }
        if (!$this->validateData($input, $rules)) {
            return $this->invalid('slides', $input);
        }

        return $this->persist('slides', function () use ($input): void {
            $this->content->saveSlide($this->optionalId($input['id']), [
                'image' => $input['image'],
                'link' => $input['link'],
                'header' => $this->localizedJson($input, 'header'),
                'body' => $this->localizedJson($input, 'body'),
                'footer' => $this->localizedJson($input, 'footer'),
                'text' => '',
            ]);
        }, $input);
    }

    public function deleteSlide(int $id): ResponseInterface|string
    {
        return $this->delete('slides', fn () => $this->content->deleteSlide($id));
    }

    public function move(string $collection, int $id): ResponseInterface|string
    {
        $input = ['direction' => (string) $this->request->getPost('direction')];
        if (!$this->validateData($input, ['direction' => 'required|in_list[up,down]'])) {
            return $this->invalid($collection);
        }

        return $this->persist($collection, fn () => $this->content->move($collection, $id, $input['direction']));
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed>|null $formRow Null renders the list; an array renders the form.
     */
    private function render(string $section, array $errors = [], ?array $formRow = null): string
    {
        $rows = $this->rows($section);
        foreach ($rows as &$row) {
            $id = (int) ($row['id'] ?? 0);
            $row['editUrl'] = site_url('admin/' . $section . '/' . $id . '/edit');
            $row['deleteUrl'] = site_url('admin/' . $section . '/' . $id . '/delete');
            $row['moveUrl'] = site_url('admin/' . $section . '/' . $id . '/move');
        }
        unset($row);
        $showForm = $formRow !== null;
        $formRow ??= [];
        if ($showForm) {
            $formRow = $this->normalizeSubmittedRow($section, $formRow);
        }
        $menuDropdowns = [];
        if ($section === 'menu') {
            $editingId = (int) ($formRow['id'] ?? 0);
            foreach ($rows as $row) {
                if (
                    strtoupper((string) ($row['lrd'] ?? '')) !== 'D'
                    || (string) ($row['side'] ?? '') !== 'top'
                    || (int) ($row['id'] ?? 0) === $editingId
                ) {
                    continue;
                }
                $menuDropdowns[] = [
                    'id' => (int) $row['id'],
                    'name' => (string) ($row['name_en'] ?? $row['name'] ?? ''),
                    'side' => (string) ($row['side'] ?? 'top'),
                ];
            }
        }
        $message = (string) service('session')->getFlashdata('admin_content_message');

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'content_index.tpl', [
            'section' => $section,
            'sectionTitle' => $this->text($section . 'Title'),
            'rows' => $rows,
            'hasRows' => $rows !== [],
            'formRow' => $formRow,
            'showForm' => $showForm,
            'isEditing' => $showForm && (int) ($formRow['id'] ?? 0) > 0,
            'locales' => self::LOCALES,
            'menuIcons' => $section === 'menu' ? NavigationIconCatalog::all() : [],
            'menuDropdowns' => $menuDropdowns,
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'message' => $message,
            'hasMessage' => $message !== '',
            'saveUrl' => site_url('admin/' . $section),
            'baseUrl' => site_url('admin/' . $section),
            'cancelUrl' => site_url('admin/' . $section),
            'createUrl' => site_url('admin/' . $section . '/new'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'text' => $this->texts(),
        ],
            title: $this->text($section . 'Title'),
            locale: $this->request->getLocale(),
            fusionEditor: $section === 'sideboxes' && $showForm,
        );
    }

    /** @return list<array<string, mixed>> */
    private function rows(string $section): array
    {
        return match ($section) {
            'menu' => $this->normalizeRows($this->content->menu(), ['name']),
            'sideboxes' => $this->normalizeRows($this->content->sideboxes(), ['displayName', 'content']),
            'slides' => $this->normalizeRows($this->content->slides(), ['header', 'body', 'footer']),
            default => [],
        };
    }

    /** @return array<string, mixed> */
    private function row(string $section, int $id): array
    {
        foreach ($this->rows($section) as $row) {
            if ((int) ($row['id'] ?? 0) === $id) {
                return $row;
            }
        }

        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    private function normalizeSubmittedRow(string $section, array $row): array
    {
        if ($section === 'sideboxes') {
            foreach (self::LOCALES as $locale) {
                $row['displayName_' . $locale] ??= (string) ($row['title_' . $locale] ?? '');
            }
        }
        if ($section === 'menu' && isset($row['kind'])) {
            $row['lrd'] = $row['kind'] === 'dropdown' ? 'D' : 'L';
        }

        return $row;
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
            if ($input[$field . '_' . $locale] !== '') {
                $translations[$locale] = $input[$field . '_' . $locale];
            }
        }

        return JsonTranslations::encode($translations);
    }

    /** @param array<string, string> $input */
    private function sanitizedLocalizedJson(array $input, string $field): string
    {
        $translations = [];
        foreach (self::LOCALES as $locale) {
            $content = $this->sanitizer->sanitize($input[$field . '_' . $locale])->content;
            if ($content !== '') {
                $translations[$locale] = $content;
            }
        }

        return JsonTranslations::encode($translations);
    }

    /** @param list<array<string, mixed>> $rows
     *  @param list<string> $fields
     *  @return list<array<string, mixed>>
     */
    private function normalizeRows(array $rows, array $fields): array
    {
        foreach ($rows as &$row) {
            foreach ($fields as $field) {
                $row[$field . 'Translations'] = JsonTranslations::decode((string) ($row[$field] ?? ''));
                foreach (self::LOCALES as $locale) {
                    $value = (string) ($row[$field . 'Translations'][$locale] ?? '');
                    $row[$field . '_' . $locale] = $field === 'content'
                        ? $this->sanitizer->sanitize($value)->content
                        : $value;
                }
            }
            if (array_key_exists('icon', $row)) {
                $row['icon'] = NavigationIconCatalog::normalize($row['icon']);
            }
            $row['restricted'] = trim((string) ($row['permission'] ?? '')) !== '';
        }

        return $rows;
    }

    /** @param array<string, mixed>|null $input */
    private function invalid(string $section, ?array $input = null): ResponseInterface|string
    {
        return $this->response->setStatusCode(422)->setBody(
            $this->render($section, $this->validator->getErrors(), $input),
        );
    }

    /** @param array<string, mixed>|null $input */
    private function persist(string $section, callable $operation, ?array $input = null): ResponseInterface|string
    {
        try {
            $operation();
        } catch (Throwable $exception) {
            log_message('error', 'Admin content operation failed: {message}', ['message' => $exception->getMessage()]);

            return $this->response->setStatusCode(500)->setBody(
                $this->render($section, ['content' => $this->text('operationFailed')], $input),
            );
        }
        service('session')->setFlashdata('admin_content_message', $this->text('saved'));

        return $this->response->redirect(site_url('admin/' . $section));
    }

    private function delete(string $section, callable $operation): ResponseInterface|string
    {
        if (!$this->validateData(
            ['confirm' => $this->request->getPost('confirm')],
            ['confirm' => 'required|in_list[delete]'],
        )) {
            return $this->response->setStatusCode(422)->setBody(
                $this->render($section, $this->validator->getErrors()),
            );
        }
        try {
            $operation();
        } catch (Throwable $exception) {
            log_message('error', 'Admin content deletion failed: {message}', ['message' => $exception->getMessage()]);
        }

        return $this->response->redirect(site_url('admin/' . $section));
    }

    private function optionalId(string $value): ?int
    {
        return $value === '' ? null : (int) $value;
    }

    /** @return array<string, string> */
    private function texts(): array
    {
        $keys = [
            'heading',
            'create',
            'edit',
            'save',
            'delete',
            'moveUp',
            'moveDown',
            'name',
            'link',
            'icon',
            'chooseIcon',
            'searchIcons',
            'noIcon',
            'closeIconPicker',
            'position',
            'positionTop',
            'positionSide',
            'positionBottom',
            'menuKind',
            'linkKind',
            'dropdownKind',
            'dropdownId',
            'noParentDropdown',
            'invalidMenuParent',
            'menuHasChildren',
            'visibility',
            'publicVisibility',
            'restrictedVisibility',
            'permission',
            'type',
            'content',
            'image',
            'header',
            'body',
            'footer',
            'actions',
            'noEntries',
            'englishRequired',
            'cancel',
        ];

        return array_combine($keys, array_map(fn (string $key): string => $this->text($key), $keys));
    }

    private function text(string $key): string
    {
        return (string) lang('Admin.' . $key);
    }

    /** @return array<string, mixed>|null */
    private function menuDropdown(int $id): ?array
    {
        foreach ($this->rows('menu') as $row) {
            if (
                (int) ($row['id'] ?? 0) === $id
                && strtoupper((string) ($row['lrd'] ?? '')) === 'D'
                && (string) ($row['side'] ?? '') === 'top'
                && (int) ($row['dropdown_id'] ?? 0) === 0
            ) {
                return $row;
            }
        }

        return null;
    }

    private function menuHasChildren(int $id): bool
    {
        foreach ($this->rows('menu') as $row) {
            if ((int) ($row['dropdown_id'] ?? 0) === $id) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $input
     */
    private function invalidWithErrors(
        string $section,
        array $errors,
        array $input,
    ): ResponseInterface {
        return $this->response->setStatusCode(422)->setBody(
            $this->render($section, $errors, $input),
        );
    }
}
