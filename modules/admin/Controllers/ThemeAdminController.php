<?php

namespace Modules\Admin\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Themes\ThemeManager;
use Modules\Admin\Services\AdminPageRenderer;
use Psr\Log\LoggerInterface;
use RuntimeException;

/** Native CI4 administration for listing and activating themes. */
final class ThemeAdminController extends Controller
{
    private ThemeManager $themes;
    private AdminPageRenderer $renderer;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->themes = service('themeManager');
        $this->renderer = module_service('admin', 'pageRenderer');
    }

    public function index(): string
    {
        return $this->renderIndex();
    }

    public function activate(): ResponseInterface|string
    {
        $input = ['theme' => trim((string) $this->request->getPost('theme'))];
        if (!$this->validateData($input, ['theme' => 'required|regex_match[/^[a-z][a-z0-9_-]*$/]|max_length[80]'])) {
            return $this->response->setStatusCode(422)->setBody($this->renderIndex($this->validator->getErrors()));
        }

        $themes = $this->themes->available($this->request->getLocale());
        $selected = null;
        foreach ($themes as $theme) {
            if ($theme['slug'] === $input['theme']) {
                $selected = $theme;
                break;
            }
        }
        if ($selected === null) {
            return $this->response->setStatusCode(422)->setBody($this->renderIndex(['theme' => $this->text('themeUnavailable')]));
        }

        try {
            $this->themes->enable($input['theme']);
        } catch (RuntimeException $exception) {
            log_message('error', 'Theme activation failed: {message}', ['message' => $exception->getMessage()]);

            return $this->response->setStatusCode(500)->setBody($this->renderIndex(['theme' => $this->text('activationFailed')]));
        }

        service('session')->setFlashdata('theme_message', lang('Admin.themeActivated', [$selected['name']]));

        return $this->response->redirect(site_url('admin/theme'));
    }

    /** @param array<string, string> $errors */
    private function renderIndex(array $errors = []): string
    {
        $this->themes->reconcile();

        $themes = array_map(function (array $theme): array {
            $theme['isActive'] = $theme['state'] === 'enabled';
            $theme['status'] = $this->text('status.' . $theme['state']);
            $theme['areaLabel'] = $this->text('themeArea.' . $theme['area']);

            return $theme;
        }, $this->themes->available($this->request->getLocale()));

        $message = (string) service('session')->getFlashdata('theme_message');

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'theme_index.tpl', [
            'themes' => $themes,
            'hasThemes' => $themes !== [],
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'message' => $message,
            'hasMessage' => $message !== '',
            'action' => site_url('admin/theme'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'locale' => $this->request->getLocale(),
        ], title: $this->text('themeTitle'), locale: $this->request->getLocale());
    }

    private function text(string $key): string
    {
        return (string) lang('Admin.' . $key);
    }
}
