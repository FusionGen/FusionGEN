<?php

declare(strict_types=1);

namespace Modules\SideboxSpotlight\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ContentSecurityPolicy;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Authorization\AuthorizationService;
use FusionGen\Authorization\Permission;
use FusionGen\Localization\JsonTranslations;
use Modules\Admin\Services\AdminPageRenderer;
use Modules\SideboxSpotlight\Infrastructure\SpotlightImageUrl;
use Modules\SideboxSpotlight\Infrastructure\SpotlightRepository;
use Psr\Log\LoggerInterface;
use Throwable;

/** Native multilingual administration for spotlight items. */
final class SpotlightAdminController extends Controller
{
    private const LOCALES = ['en', 'fr', 'es', 'ro', 'de'];

    private AdminPageRenderer $pages;
    private AuthorizationService $authorization;
    private SpotlightRepository $repository;
    private SpotlightImageUrl $images;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->pages = module_service('admin', 'pageRenderer');
        $this->authorization = service('authorization');
        $this->repository = module_service('sidebox_spotlight', 'repository');
        $this->images = new SpotlightImageUrl(base_url());
    }

    public function index(): string
    {
        $items = array_map(fn (array $item): array => $this->present($item), $this->repository->all());

        return $this->pages->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'admin_index.tpl',
            [
                'items' => $items,
                'hasItems' => $items !== [],
                'canAdd' => $this->allowed('add'),
                'canEdit' => $this->allowed('edit'),
                'canRemove' => $this->allowed('remove'),
                'createUrl' => site_url('sidebox_spotlight/admin/new'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'notice' => (string) (session()->getFlashdata('spotlight_notice') ?? ''),
                'text' => $this->texts([
                    'adminTitle',
                    'newItem',
                    'preview',
                    'title',
                    'contents',
                    'actions',
                    'moveUp',
                    'moveDown',
                    'edit',
                    'delete',
                    'confirmDeleteTitle',
                    'confirmDelete',
                    'confirmDeleteButton',
                    'cancel',
                    'noItems',
                    'moveFailed',
                ]),
            ],
            title: $this->text('adminTitle'),
            locale: $this->request->getLocale(),
        );
    }

    public function createForm(): string
    {
        return $this->renderForm(
            $this->emptyInput(),
            site_url('sidebox_spotlight/admin'),
            $this->text('newItem'),
        );
    }

    public function create(): ResponseInterface|string
    {
        $input = $this->input();
        $errors = $this->validateInput($input);
        if ($errors !== []) {
            return $this->response->setStatusCode(422)->setBody($this->renderForm(
                $input,
                site_url('sidebox_spotlight/admin'),
                $this->text('newItem'),
                $errors,
            ));
        }

        try {
            $this->repository->create($this->persistenceData($input));
            session()->setFlashdata('spotlight_notice', $this->text('created'));

            return $this->response->redirect(site_url('sidebox_spotlight/admin'));
        } catch (Throwable $exception) {
            $this->logFailure('creation', $exception);

            return $this->response->setStatusCode(500)->setBody($this->renderForm(
                $input,
                site_url('sidebox_spotlight/admin'),
                $this->text('newItem'),
                ['persistence' => $this->text('saveFailed')],
            ));
        }
    }

    public function editForm(int $id): string
    {
        $item = $this->repository->find($id);
        if ($item === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->renderForm(
            $this->formData($item),
            site_url('sidebox_spotlight/admin/' . $id),
            $this->text('editItem'),
            [],
            $id,
        );
    }

    public function update(int $id): ResponseInterface|string
    {
        if ($this->repository->find($id) === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $input = $this->input();
        $errors = $this->validateInput($input);
        if ($errors !== []) {
            return $this->response->setStatusCode(422)->setBody($this->renderForm(
                $input,
                site_url('sidebox_spotlight/admin/' . $id),
                $this->text('editItem'),
                $errors,
                $id,
            ));
        }

        try {
            if (!$this->repository->update($id, $this->persistenceData($input))) {
                throw new \RuntimeException('Spotlight update returned false.');
            }
            session()->setFlashdata('spotlight_notice', $this->text('updated'));

            return $this->response->redirect(site_url('sidebox_spotlight/admin'));
        } catch (Throwable $exception) {
            $this->logFailure('update', $exception);

            return $this->response->setStatusCode(500)->setBody($this->renderForm(
                $input,
                site_url('sidebox_spotlight/admin/' . $id),
                $this->text('editItem'),
                ['persistence' => $this->text('saveFailed')],
                $id,
            ));
        }
    }

    public function move(int $id): ResponseInterface
    {
        $input = ['direction' => (string) $this->request->getPost('direction')];
        if (!$this->validateData($input, ['direction' => 'required|in_list[up,down]'])) {
            return $this->moveResponse(false, 422);
        }
        if ($this->repository->find($id) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        try {
            $moved = $this->repository->move($id, $input['direction']);
        } catch (Throwable $exception) {
            $this->logFailure('move', $exception);
            $moved = false;
        }

        return $this->moveResponse($moved, $moved ? 200 : 409);
    }

    public function delete(int $id): ResponseInterface|string
    {
        $input = ['confirm' => (string) $this->request->getPost('confirm')];
        if (!$this->validateData($input, ['confirm' => 'required|in_list[delete]'])) {
            return $this->response->setStatusCode(422)->setBody($this->text('invalidDeletion'));
        }
        if ($this->repository->find($id) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        try {
            if (!$this->repository->delete($id)) {
                throw new \RuntimeException('Spotlight deletion returned false.');
            }
            session()->setFlashdata('spotlight_notice', $this->text('deleted'));

            return $this->response->redirect(site_url('sidebox_spotlight/admin'));
        } catch (Throwable $exception) {
            $this->logFailure('deletion', $exception);

            return $this->response->setStatusCode(500)->setBody($this->text('deleteFailed'));
        }
    }

    /** @return array<string, string> */
    private function input(): array
    {
        $input = ['image' => trim((string) $this->request->getPost('image'))];
        foreach (self::LOCALES as $locale) {
            $input['title_' . $locale] = trim((string) $this->request->getPost('title_' . $locale));
            $input['contents_' . $locale] = trim((string) $this->request->getPost('contents_' . $locale));
        }

        return $input;
    }

    /** @param array<string, string> $input @return array<string, string> */
    private function validateInput(array $input): array
    {
        $rules = ['image' => 'permit_empty|max_length[255]'];
        foreach (self::LOCALES as $locale) {
            $rules['title_' . $locale] = $locale === 'en'
                ? 'required|max_length[100]'
                : 'permit_empty|max_length[100]';
            $rules['contents_' . $locale] = 'permit_empty|max_length[255]';
        }
        if (!$this->validateData($input, $rules)) {
            return $this->validator->getErrors();
        }
        if ($this->images->normalize($input['image']) === null) {
            return ['image' => $this->text('invalidImage')];
        }

        return [];
    }

    /** @param array<string, string> $input @return array{image: string, title: string, contents: string} */
    private function persistenceData(array $input): array
    {
        return [
            'image' => $input['image'],
            'title' => $this->translations($input, 'title'),
            'contents' => $this->translations($input, 'contents'),
        ];
    }

    /** @param array<string, mixed> $item @return array<string, string> */
    private function formData(array $item): array
    {
        $input = ['image' => (string) ($item['image'] ?? '')];
        foreach (['title', 'contents'] as $field) {
            $translations = JsonTranslations::decode((string) ($item[$field] ?? ''));
            foreach (self::LOCALES as $locale) {
                $input[$field . '_' . $locale] = (string) ($translations[$locale] ?? '');
            }
        }

        return $input;
    }

    /** @return array<string, string> */
    private function emptyInput(): array
    {
        $input = ['image' => ''];
        foreach (['title', 'contents'] as $field) {
            foreach (self::LOCALES as $locale) {
                $input[$field . '_' . $locale] = '';
            }
        }

        return $input;
    }

    /** @param array<string, mixed> $item @return array<string, mixed> */
    private function present(array $item): array
    {
        $id = (int) ($item['id'] ?? 0);
        $image = $this->images->normalize((string) ($item['image'] ?? ''));
        if (($image['origin'] ?? '') !== '') {
            $csp = service('csp');
            if ($csp instanceof ContentSecurityPolicy) {
                $csp->addImageSrc($image['origin']);
            }
        }

        return [
            'id' => $id,
            'image' => $image['url'] ?? '',
            'title' => JsonTranslations::value(
                (string) ($item['title'] ?? ''),
                $this->request->getLocale(),
            ),
            'contents' => JsonTranslations::value(
                (string) ($item['contents'] ?? ''),
                $this->request->getLocale(),
            ),
            'editUrl' => site_url('sidebox_spotlight/admin/' . $id),
            'moveUrl' => site_url('sidebox_spotlight/admin/' . $id . '/move'),
            'deleteUrl' => site_url('sidebox_spotlight/admin/' . $id . '/delete'),
        ];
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

    /** @param array<string, string> $input @param array<string, string> $errors */
    private function renderForm(
        array $input,
        string $action,
        string $heading,
        array $errors = [],
        ?int $id = null,
    ): string {
        return $this->pages->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'admin_form.tpl',
            [
                'heading' => $heading,
                'action' => $action,
                'input' => $input,
                'locales' => self::LOCALES,
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'indexUrl' => site_url('sidebox_spotlight/admin'),
                'isEdit' => $id !== null,
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => $this->texts([
                    'back',
                    'image',
                    'imageHelp',
                    'title',
                    'contents',
                    'save',
                ]),
            ],
            title: $heading,
            locale: $this->request->getLocale(),
        );
    }

    private function moveResponse(bool $moved, int $status): ResponseInterface
    {
        if (!$this->request->isAJAX()) {
            if (!$moved) {
                session()->setFlashdata('spotlight_notice', $this->text('moveFailed'));
            }

            return $this->response->redirect(site_url('sidebox_spotlight/admin'));
        }

        return $this->response->setStatusCode($status)->setJSON([
            'ok' => $moved,
            'message' => $moved ? '' : $this->text('moveFailed'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    private function allowed(string $permission): bool
    {
        return $this->authorization->isGranted(new Permission('sidebox_spotlight', $permission));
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
        return (string) lang('SideboxSpotlight.' . $key);
    }

    private function logFailure(string $operation, Throwable $exception): void
    {
        log_message('error', 'Spotlight {operation} failed: {type}', [
            'operation' => $operation,
            'type' => $exception::class,
        ]);
    }
}
