<?php

namespace Modules\Vote\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Authorization\Permission;
use Modules\Admin\Services\AdminPageRenderer;
use Modules\Vote\Infrastructure\CallbackProvider;
use Modules\Vote\Infrastructure\CallbackRegistry;
use Modules\Vote\Infrastructure\VoteRepository;
use Psr\Log\LoggerInterface;

final class VoteAdminController extends Controller
{
    private VoteRepository $votes;
    private CallbackRegistry $callbacks;
    private AdminPageRenderer $renderer;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void
    {
        parent::initController($request, $response, $logger);
        $this->response->setHeader('Cache-Control', 'private, no-store, max-age=0');
        $this->votes = module_service('vote', 'votes');
        $this->callbacks = module_service('vote', 'callbacks');
        $this->renderer = module_service('admin', 'pageRenderer');
    }

    public function index(): string
    {
        $sites = $this->votes->sites(0, '0.0.0.0');

        return $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'admin_index.tpl',
            [
                'sites' => $sites,
                'hasSites' => $sites !== [],
                'canCreate' => $this->can('create'),
                'canEdit' => $this->can('edit'),
                'canDelete' => $this->can('delete'),
                'createUrl' => site_url('vote/admin/new'),
                'baseUrl' => site_url('vote/admin'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => $this->text(),
            ],
            title: (string) lang('Vote.topsites'),
            locale: $this->request->getLocale(),
        );
    }

    public function createForm(): string
    {
        return $this->renderForm($this->emptySite());
    }

    public function editForm(int $id): string
    {
        return $this->renderForm($this->requireSite($id), true);
    }

    public function create(): ResponseInterface
    {
        $values = $this->values();
        if (!$this->valid($values)) {
            return $this->invalidForm($values);
        }
        $this->votes->create($values);

        return $this->redirect();
    }

    public function update(int $id): ResponseInterface
    {
        $this->requireSite($id);
        $values = $this->values();
        if (!$this->valid($values)) {
            $values['id'] = $id;

            return $this->invalidForm($values, true);
        }
        $this->votes->update($id, $values);

        return $this->redirect();
    }

    public function delete(int $id): ResponseInterface
    {
        $this->requireSite($id);
        if (!$this->validateData([
            'confirm' => $this->request->getPost('confirm'),
        ], ['confirm' => 'required|in_list[delete]'])) {
            return $this->invalid();
        }
        $this->votes->delete($id);

        return $this->redirect();
    }

    public function autofill(): ResponseInterface
    {
        $url = trim((string) $this->request->getPost('url'));
        if (
            !$this->validateData(
                ['url' => $url],
                ['url' => 'required|valid_url|max_length[255]'],
            )
            || !$this->safeUrl($url)
        ) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => ['url' => (string) lang('Vote.invalidUrl')],
                'csrfHash' => csrf_hash(),
            ]);
        }
        $provider = $this->callbacks->forUrl($url);
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $image = $provider === null ? '' : $this->bundledImage($provider->siteHost);
        $callbackUrl = $this->callbackUrl($provider);

        return $this->response->setJSON([
            'name' => preg_replace('/^www\./', '', $host),
            'callbackSupported' => $callbackUrl !== '',
            'callbackProvider' => $provider?->slug ?? '',
            'callbackMethod' => $provider?->method ?? '',
            'callbackUrl' => $callbackUrl,
            'image' => $image,
            'csrfHash' => csrf_hash(),
        ]);
    }

    /**
     * @param array<string, mixed> $selected
     * @param array<string, string> $errors
     */
    private function renderForm(
        array $selected,
        bool $editing = false,
        array $errors = [],
    ): string
    {
        $provider = $this->callbacks->forUrl((string) ($selected['vote_url'] ?? ''));
        $callbackUrl = $this->callbackUrl($provider);

        return $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'admin_form.tpl',
            [
                'selected' => $selected,
                'editing' => $editing,
                'action' => !$editing
                    ? site_url('vote/admin')
                    : site_url('vote/admin/' . (int) $selected['id']),
                'baseUrl' => site_url('vote/admin'),
                'autofillUrl' => site_url('vote/admin/autofill'),
                'callbackProvider' => $provider?->slug ?? '',
                'callbackMethod' => $provider?->method ?? '',
                'callbackUrl' => $callbackUrl,
                'callbackSupported' => $callbackUrl !== '',
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'locale' => $this->request->getLocale(),
                'text' => $this->text(),
            ],
            title: (string) lang($editing ? 'Vote.editTopsite' : 'Vote.newTopsite'),
            locale: $this->request->getLocale(),
        );
    }

    /** @return array<string, int|string> */
    private function values(): array
    {
        return [
            'vote_sitename' => trim((string) $this->request->getPost('vote_sitename')),
            'vote_url' => trim((string) $this->request->getPost('vote_url')),
            'vote_image' => trim((string) $this->request->getPost('vote_image')),
            'hour_interval' => (string) $this->request->getPost('hour_interval'),
            'points_per_vote' => (string) $this->request->getPost('points_per_vote'),
            'callback_enabled' => (string) $this->request->getPost('callback_enabled'),
        ];
    }

    /** @param array<string, int|string> $values */
    private function valid(array &$values): bool
    {
        $validationValues = $values;
        $validationValues['vote_url'] = str_replace(
            '{user_id}',
            '1',
            (string) $values['vote_url'],
        );
        if (!$this->validateData($validationValues, [
            'vote_sitename' => 'required|max_length[50]',
            'vote_url' => 'required|valid_url|max_length[255]',
            'vote_image' => 'permit_empty|valid_url|max_length[255]',
            'hour_interval' => 'required|is_natural_no_zero|less_than_equal_to[168]',
            'points_per_vote' => 'required|is_natural|less_than_equal_to[255]',
            'callback_enabled' => 'required|in_list[0,1]',
        ])) {
            return false;
        }
        if (!$this->safeUrl((string) $values['vote_url'])) {
            return false;
        }
        if ($values['vote_image'] !== '' && !$this->safeUrl((string) $values['vote_image'])) {
            return false;
        }
        if (
            (int) $values['callback_enabled'] === 1
            && $this->callbacks->forUrl(
                (string) $values['vote_url'],
            ) === null
        ) {
            return false;
        }
        $values['hour_interval'] = (int) $values['hour_interval'];
        $values['points_per_vote'] = (int) $values['points_per_vote'];
        $values['callback_enabled'] = (int) $values['callback_enabled'];
        $values['vote_image'] = $values['vote_image'] === '' ? '' : $values['vote_image'];

        return true;
    }

    private function safeUrl(string $url): bool
    {
        $templateHost = parse_url($url, PHP_URL_HOST);
        if (!is_string($templateHost) || str_contains($templateHost, '{user_id}')) {
            return false;
        }
        $candidate = str_replace('{user_id}', '1', $url);
        $parts = parse_url($candidate);
        if (
            !is_array($parts)
            || array_key_exists('user', $parts)
            || array_key_exists('pass', $parts)
            || array_key_exists('port', $parts)
            || array_key_exists('fragment', $parts)
        ) {
            return false;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));

        return filter_var($candidate, FILTER_VALIDATE_URL) !== false
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && str_contains($host, '.')
            && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }

    /** @return array<string, mixed> */
    private function requireSite(int $id): array
    {
        $site = $this->votes->site($id);
        if ($site === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $site;
    }

    private function bundledImage(string $host): string
    {
        foreach (['jpg', 'png', 'gif'] as $extension) {
            try {
                return service('assetUrlGenerator')->module(
                    'vote',
                    'images/vote_sites/' . $host . '.' . $extension,
                );
            } catch (\Throwable) {
            }
        }

        return '';
    }

    private function callbackUrl(?CallbackProvider $provider): string
    {
        if ($provider === null) {
            return '';
        }
        $token = $this->callbacks->token($provider);

        return $token === ''
            ? ''
            : site_url('vote/callback/' . $provider->slug . '/' . $token);
    }

    private function can(string $permission): bool
    {
        return service('authorization')->isGranted(new Permission('vote', $permission));
    }

    private function invalid(): ResponseInterface
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $this->validator->getErrors() ?: ['vote' => (string) lang('Vote.invalidSite')],
                'csrfHash' => csrf_hash(),
            ]);
        }

        service('session')->setFlashdata('vote.message', (string) lang('Vote.invalidSite'));

        return $this->redirect();
    }

    /** @param array<string, mixed> $values */
    private function invalidForm(array $values, bool $editing = false): ResponseInterface
    {
        if ($this->request->isAJAX()) {
            return $this->invalid();
        }

        return $this->response->setStatusCode(422)->setBody($this->renderForm(
            $values,
            $editing,
            $this->validator->getErrors() ?: [
                'vote' => (string) lang('Vote.invalidSite'),
            ],
        ));
    }

    private function redirect(): ResponseInterface
    {
        return $this->response->redirect(site_url('vote/admin'));
    }

    /** @return array<string, int|string> */
    private function emptySite(): array
    {
        return [
            'id' => 0,
            'vote_sitename' => '',
            'vote_url' => 'https://',
            'vote_image' => '',
            'hour_interval' => 12,
            'points_per_vote' => 1,
            'callback_enabled' => 0,
        ];
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'topsites',
            'newTopsite',
            'editTopsite',
            'image',
            'name',
            'interval',
            'points',
            'actions',
            'edit',
            'delete',
            'save',
            'voteUrl',
            'voteImage',
            'callback',
            'callbackProvider',
            'callbackEndpoint',
            'callbackMethod',
            'callbackUnsupported',
            'yes',
            'no',
            'confirmDelete',
            'noSites',
            'invalidSite',
            'autofillFailed',
            'back',
        ];

        return array_combine($keys, array_map(static fn (string $key): string => (string) lang('Vote.' . $key), $keys));
    }
}
