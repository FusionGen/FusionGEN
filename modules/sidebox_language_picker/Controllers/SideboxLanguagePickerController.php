<?php

namespace Modules\SideboxLanguagePicker\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;
use Config\App;
use FusionGen\Modules\Routes\AutoRouteController;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemePageRenderer;
use Modules\SideboxLanguagePicker\Infrastructure\LocalePreferenceWriter;

/** Handles language selection through the language-picker module. */
final class SideboxLanguagePickerController extends Controller implements AutoRouteController
{
    private SmartyRenderer $renderer;
    private ThemePageRenderer $theme;

    public function initController($request, $response, $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->renderer = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
    }

    public function getIndex(): string
    {
        return $this->renderForm();
    }

    /** Refresh the native session-CSRF token before changing language after AJAX requests. */
    public function getToken(): ResponseInterface
    {
        return $this->response
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setJSON(['csrfName' => csrf_token(), 'csrfHash' => csrf_hash()]);
    }

    public function postSetLocale(): ResponseInterface|string
    {
        $input = ['locale' => (string) $this->request->getPost('locale')];
        if (!$this->validateData($input, ['locale' => $this->localeRule()])) {
            return $this->response
                ->setStatusCode(422)
                ->setBody($this->renderForm($this->validator->getErrors()));
        }

        $this->preferences()->save($input['locale']);

        return $this->response->redirect($this->returnPath());
    }

    /** @param array<string, string> $errors */
    private function renderForm(array $errors = []): string
    {
        $locale = $this->request->getLocale();
        $languages = [];
        foreach (config(App::class)->supportedLocales as $code) {
            $languages[] = [
                'code' => $code,
                'name' => lang('SideboxLanguagePicker.language.' . $code),
            ];
        }

        $content = $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'form.tpl', [
            'languages' => $languages,
            'locale' => $locale,
            'errors' => $errors,
            'hasErrors' => $errors !== [],
            'action' => site_url('sidebox_language_picker/set-locale'),
            'returnTo' => $this->safeReturnPath((string) $this->request->getGet('return_to')),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);

        return $this->theme->render(
            $content,
            (string) lang('SideboxLanguagePicker.heading'),
            $locale,
        );
    }

    private function localeRule(): string
    {
        return 'required|in_list[' . implode(',', config(App::class)->supportedLocales) . ']';
    }

    private function returnPath(): string
    {
        return $this->safeReturnPath((string) $this->request->getPost('return_to'));
    }

    private function safeReturnPath(string $path): string
    {
        return str_starts_with($path, '/')
            && !str_starts_with($path, '//')
            && !str_contains($path, '\\')
            ? $path
            : site_url('/');
    }

    private function preferences(): LocalePreferenceWriter
    {
        return module_service('sidebox_language_picker', 'preferences');
    }
}
