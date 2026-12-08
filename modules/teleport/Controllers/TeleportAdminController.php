<?php

declare(strict_types=1);

namespace Modules\Teleport\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Events\Events;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Authorization\AuthorizationService;
use FusionGen\Authorization\Permission;
use FusionGen\Localization\JsonTranslations;
use FusionGen\Realms\RealmRegistry;
use FusionGen\Wow\WowCatalog;
use Modules\Admin\Services\AdminPageRenderer;
use Modules\Teleport\Infrastructure\TeleportLocationRepository;
use Psr\Log\LoggerInterface;
use Throwable;

/** Native administration for emulator-independent teleport-location metadata. */
final class TeleportAdminController extends Controller
{
    private const LOCALES = ['en', 'fr', 'es', 'ro', 'de'];

    private AdminPageRenderer $pages;
    private AuthorizationService $authorization;
    private TeleportLocationRepository $locations;
    private RealmRegistry $realms;
    private WowCatalog $wow;

    /** @var array{max_vp_cost: int, max_dp_cost: int, max_gold_cost: int} */
    private array $settings;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->pages = module_service('admin', 'pageRenderer');
        $this->authorization = service('authorization');
        $this->locations = module_service('teleport', 'locations');
        $this->realms = service('realmRegistry');
        $this->wow = service('wowCatalog');
        $settings = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Settings.php';
        $this->settings = [
            'max_vp_cost' => max(0, min(2_000_000_000, (int) ($settings['max_vp_cost'] ?? 2_000_000_000))),
            'max_dp_cost' => max(0, min(2_000_000_000, (int) ($settings['max_dp_cost'] ?? 2_000_000_000))),
            'max_gold_cost' => max(0, min(429_496, (int) ($settings['max_gold_cost'] ?? 429_496))),
        ];
    }

    public function index(): string
    {
        $locations = array_map(fn (array $location): array => $this->present($location), $this->locations->all());

        return $this->pages->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'admin_index.tpl',
            [
                'locations' => $locations,
                'hasLocations' => $locations !== [],
                'canAdd' => $this->allowed('add'),
                'canEdit' => $this->allowed('edit'),
                'canRemove' => $this->allowed('remove'),
                'createUrl' => site_url('teleport/admin/new'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'notice' => (string) (session()->getFlashdata('teleport_notice') ?? ''),
                'text' => $this->texts([
                    'adminTitle', 'newLocation', 'name', 'description', 'realm', 'map', 'price',
                    'section', 'requiredLevel', 'faction', 'actions', 'edit', 'delete',
                    'confirmDelete', 'noLocations',
                ]),
            ],
            title: $this->text('adminTitle'),
            locale: $this->request->getLocale(),
        );
    }

    public function createForm(): string
    {
        return $this->renderForm($this->emptyInput(), site_url('teleport/admin'), $this->text('newLocation'));
    }

    public function create(): ResponseInterface|string
    {
        $input = $this->input();
        $errors = $this->validateInput($input);
        if ($errors !== []) {
            return $this->response->setStatusCode(422)->setBody(
                $this->renderForm($input, site_url('teleport/admin'), $this->text('newLocation'), $errors),
            );
        }

        try {
            $data = $this->persistenceData($input);
            $id = $this->locations->create($data);
            Events::trigger('teleport.locationCreated', $id, $data);
            session()->setFlashdata('teleport_notice', $this->text('locationCreated'));

            return $this->response->redirect(site_url('teleport/admin'));
        } catch (Throwable $exception) {
            log_message(
                'error',
                'Teleport location creation failed: {message}',
                ['message' => $exception->getMessage()],
            );

            return $this->response->setStatusCode(500)->setBody(
                $this->renderForm(
                    $input,
                    site_url('teleport/admin'),
                    $this->text('newLocation'),
                    ['persistence' => $this->text('locationSaveFailed')],
                ),
            );
        }
    }

    public function editForm(int $id): string
    {
        $location = $this->locations->find($id);
        if ($location === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->renderForm(
            $this->formData($location),
            site_url('teleport/admin/' . $id),
            $this->text('editLocation'),
            [],
            $id,
        );
    }

    public function update(int $id): ResponseInterface|string
    {
        if ($this->locations->find($id) === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $input = $this->input();
        $errors = $this->validateInput($input);
        if ($errors !== []) {
            return $this->response->setStatusCode(422)->setBody(
                $this->renderForm(
                    $input,
                    site_url('teleport/admin/' . $id),
                    $this->text('editLocation'),
                    $errors,
                    $id,
                ),
            );
        }

        try {
            $data = $this->persistenceData($input);
            $this->locations->update($id, $data);
            Events::trigger('teleport.locationUpdated', $id, $data);
            session()->setFlashdata('teleport_notice', $this->text('locationUpdated'));

            return $this->response->redirect(site_url('teleport/admin'));
        } catch (Throwable $exception) {
            log_message('error', 'Teleport location update failed: {message}', ['message' => $exception->getMessage()]);

            return $this->response->setStatusCode(500)->setBody(
                $this->renderForm(
                    $input,
                    site_url('teleport/admin/' . $id),
                    $this->text('editLocation'),
                    ['persistence' => $this->text('locationSaveFailed')],
                    $id,
                ),
            );
        }
    }

    public function delete(int $id): ResponseInterface|string
    {
        $confirmation = ['confirm' => (string) $this->request->getPost('confirm')];
        if (!$this->validateData($confirmation, ['confirm' => 'required|in_list[delete]'])) {
            return $this->response->setStatusCode(422)->setBody($this->text('invalidDeletion'));
        }
        if ($this->locations->find($id) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        try {
            $this->locations->delete($id);
            Events::trigger('teleport.locationDeleted', $id);
            session()->setFlashdata('teleport_notice', $this->text('locationDeleted'));

            return $this->response->redirect(site_url('teleport/admin'));
        } catch (Throwable $exception) {
            log_message(
                'error',
                'Teleport location deletion failed: {message}',
                ['message' => $exception->getMessage()],
            );

            return $this->response->setStatusCode(500)->setBody($this->text('locationDeleteFailed'));
        }
    }

    /** @return array<string, string> */
    private function input(): array
    {
        $input = [
            'realm' => (string) $this->request->getPost('realm'),
            'x' => $this->decimalInput('x'),
            'y' => $this->decimalInput('y'),
            'z' => $this->decimalInput('z'),
            'orientation' => $this->decimalInput('orientation'),
            'map_id' => (string) $this->request->getPost('map_id'),
            'price_type' => (string) $this->request->getPost('price_type'),
            'price' => (string) $this->request->getPost('price'),
            'required_faction' => (string) $this->request->getPost('required_faction'),
            'required_level' => (string) $this->request->getPost('required_level'),
        ];
        foreach (self::LOCALES as $locale) {
            $input['name_' . $locale] = trim((string) $this->request->getPost('name_' . $locale));
            $input['description_' . $locale] = trim((string) $this->request->getPost('description_' . $locale));
            $input['section_' . $locale] = trim((string) $this->request->getPost('section_' . $locale));
        }

        return $input;
    }

    /** @param array<string, string> $input @return array<string, string> */
    private function validateInput(array $input): array
    {
        $rules = [
            'realm' => 'required|is_natural_no_zero|max_length[10]',
            'x' => 'required|max_length[30]|regex_match[/^-?[0-9]+(?:\\.[0-9]+)?$/]',
            'y' => 'required|max_length[30]|regex_match[/^-?[0-9]+(?:\\.[0-9]+)?$/]',
            'z' => 'required|max_length[30]|regex_match[/^-?[0-9]+(?:\\.[0-9]+)?$/]',
            'orientation' => 'required|max_length[30]|regex_match[/^-?[0-9]+(?:\\.[0-9]+)?$/]',
            'map_id' => 'required|is_natural|less_than_equal_to[32767]',
            'price_type' => 'required|in_list[free,vp,dp,gold]',
            'price' => 'required|is_natural|max_length[10]',
            'required_faction' => 'required|in_list[0,1,2]',
            'required_level' => 'required|is_natural|less_than_equal_to[255]',
        ];
        foreach (self::LOCALES as $locale) {
            $rules['name_' . $locale] = $locale === 'en'
                ? 'required|max_length[255]'
                : 'permit_empty|max_length[255]';
            $rules['description_' . $locale] = 'permit_empty|max_length[255]';
            $rules['section_' . $locale] = 'permit_empty|max_length[100]';
        }
        if (!$this->validateData($input, $rules)) {
            return $this->validator->getErrors();
        }
        if ($this->realms->find((int) $input['realm']) === null) {
            return ['realm' => $this->text('invalidRealm')];
        }
        foreach (['x', 'y', 'z', 'orientation'] as $field) {
            $value = (float) $input[$field];
            if (!is_finite($value) || abs($value) > 1_000_000) {
                return [$field => $this->text('invalidCoordinate')];
            }
        }
        $price = (int) $input['price'];
        $maximum = match ($input['price_type']) {
            'vp' => $this->settings['max_vp_cost'],
            'dp' => $this->settings['max_dp_cost'],
            'gold' => $this->settings['max_gold_cost'],
            default => 0,
        };
        if (
            ($input['price_type'] === 'free' && $price !== 0)
            || ($input['price_type'] !== 'free' && $price === 0)
            || $price > $maximum
        ) {
            return ['price' => $this->text('invalidPrice')];
        }

        return [];
    }

    /** @param array<string, string> $input @return array<string, int|float|string> */
    private function persistenceData(array $input): array
    {
        $price = (int) $input['price'];

        return [
            'name' => $this->translations($input, 'name'),
            'description' => $this->translations($input, 'description'),
            'section' => $this->translations($input, 'section'),
            'realm' => (int) $input['realm'],
            'x' => (float) $input['x'],
            'y' => (float) $input['y'],
            'z' => (float) $input['z'],
            'orientation' => (float) $input['orientation'],
            'mapId' => (int) $input['map_id'],
            'vpCost' => $input['price_type'] === 'vp' ? $price : 0,
            'dpCost' => $input['price_type'] === 'dp' ? $price : 0,
            'goldCost' => $input['price_type'] === 'gold' ? $price : 0,
            'required_faction' => (int) $input['required_faction'],
            'required_level' => (int) $input['required_level'],
        ];
    }

    /** @param array<string, mixed> $location @return array<string, mixed> */
    private function present(array $location): array
    {
        $form = $this->formData($location);
        $price = match ($form['price_type']) {
            'vp' => $form['price'] . ' ' . $this->text('vp'),
            'dp' => $form['price'] . ' ' . $this->text('dp'),
            'gold' => $form['price'] . ' ' . $this->text('gold'),
            default => $this->text('free'),
        };
        $faction = match ((int) $location['required_faction']) {
            1 => $this->text('alliance'),
            2 => $this->text('horde'),
            default => $this->text('anyFaction'),
        };
        $section = JsonTranslations::value(
            (string) ($location['section'] ?? ''),
            $this->request->getLocale(),
        );
        if ($section === '') {
            $section = $this->text('generalSection');
        }

        return [
            'name' => JsonTranslations::value((string) ($location['name'] ?? ''), $this->request->getLocale()),
            'description' => JsonTranslations::value(
                (string) ($location['description'] ?? ''),
                $this->request->getLocale(),
            ),
            'priceLabel' => $price,
            'factionLabel' => $faction,
            'sectionLabel' => $section,
            'mapLabel' => $this->wow->map((int) ($location['mapId'] ?? 0))
                . ' (' . (int) ($location['mapId'] ?? 0) . ')',
            'requiredLevel' => max(0, (int) ($location['required_level'] ?? 0)),
            'editUrl' => site_url('teleport/admin/' . $location['id']),
            'deleteUrl' => site_url('teleport/admin/' . $location['id'] . '/delete'),
        ] + $location;
    }

    /** @param array<string, mixed> $location @return array<string, string> */
    private function formData(array $location): array
    {
        $type = 'free';
        $price = 0;
        foreach (['vp' => 'vpCost', 'dp' => 'dpCost', 'gold' => 'goldCost'] as $candidate => $column) {
            if ((int) ($location[$column] ?? 0) > 0) {
                $type = $candidate;
                $price = (int) $location[$column];
                break;
            }
        }

        $data = [
            'realm' => (string) ($location['realm'] ?? ''),
            'x' => (string) ($location['x'] ?? ''),
            'y' => (string) ($location['y'] ?? ''),
            'z' => (string) ($location['z'] ?? ''),
            'orientation' => (string) ($location['orientation'] ?? ''),
            'map_id' => (string) ($location['mapId'] ?? ''),
            'price_type' => $type,
            'price' => (string) $price,
            'required_faction' => (string) ($location['required_faction'] ?? '0'),
            'required_level' => (string) ($location['required_level'] ?? '1'),
        ];
        foreach (['name', 'description', 'section'] as $field) {
            $translations = JsonTranslations::decode((string) ($location[$field] ?? ''));
            foreach (self::LOCALES as $locale) {
                $data[$field . '_' . $locale] = (string) ($translations[$locale] ?? '');
            }
        }

        return $data;
    }

    /** @return array<string, string> */
    private function emptyInput(): array
    {
        $input = [
            'realm' => '',
            'x' => '0',
            'y' => '0',
            'z' => '0',
            'orientation' => '0',
            'map_id' => '0',
            'price_type' => 'free',
            'price' => '0',
            'required_faction' => '0',
            'required_level' => '1',
        ];
        foreach (['name', 'description', 'section'] as $field) {
            foreach (self::LOCALES as $locale) {
                $input[$field . '_' . $locale] = '';
            }
        }

        return $input;
    }

    /** @param array<string, string> $input @param array<string, string> $errors */
    private function renderForm(
        array $input,
        string $action,
        string $heading,
        array $errors = [],
        ?int $id = null,
    ): string {
        $realms = array_map(fn ($realm): array => [
            'id' => $realm->id,
            'name' => $realm->name,
            'expansion' => $realm->expansion,
            'selected' => (int) $input['realm'] === $realm->id,
        ], $this->realms->all());
        $mapOptions = array_map(fn (array $map): array => $map + [
            'selected' => (int) $input['map_id'] === $map['id'],
        ], $this->wow->mapOptions());
        $priceTypes = array_map(fn (string $type): array => [
            'value' => $type,
            'label' => $this->text($type),
            'selected' => $input['price_type'] === $type,
        ], ['free', 'vp', 'dp', 'gold']);
        $factions = array_map(fn (int $faction): array => [
            'value' => $faction,
            'label' => $this->text(match ($faction) {
                1 => 'alliance',
                2 => 'horde',
                default => 'anyFaction',
            }),
            'selected' => (int) $input['required_faction'] === $faction,
        ], [0, 1, 2]);

        return $this->pages->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'admin_form.tpl',
            [
                'heading' => $heading,
                'action' => $action,
                'input' => $input,
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'realms' => $realms,
                'hasRealms' => $realms !== [],
                'priceTypes' => $priceTypes,
                'factions' => $factions,
                'mapOptions' => $mapOptions,
                'locales' => self::LOCALES,
                'indexUrl' => site_url('teleport/admin'),
                'isEdit' => $id !== null,
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => $this->texts([
                    'back', 'name', 'description', 'realm', 'coordinates', 'x', 'y', 'z',
                    'orientation', 'mapId', 'mapPreset', 'customMap', 'mapHelp',
                    'priceType', 'price', 'faction', 'save',
                    'section', 'sectionHelp', 'requiredLevel', 'requiredLevelHelp',
                    'noRealms', 'priceHelp',
                ]),
            ],
            title: $heading,
            locale: $this->request->getLocale(),
        );
    }

    private function decimalInput(string $field): string
    {
        return str_replace(',', '.', trim((string) $this->request->getPost($field)));
    }

    /** @param array<string, string> $input */
    private function translations(array $input, string $field): string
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

    private function allowed(string $permission): bool
    {
        return $this->authorization->isGranted(new Permission('teleport', $permission));
    }

    /** @param list<string> $keys @return array<string, string> */
    private function texts(array $keys): array
    {
        return array_combine(
            $keys,
            array_map(fn (string $key): string => $this->text($key), $keys),
        );
    }

    private function text(string $key): string
    {
        return (string) lang('Teleport.' . $key);
    }
}
