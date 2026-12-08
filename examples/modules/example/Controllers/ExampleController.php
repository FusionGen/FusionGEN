<?php

declare(strict_types=1);

namespace Modules\Example\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Modules\Routes\AutoRouteController;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemePageRenderer;
use Modules\Example\Infrastructure\GreetingService;
use Psr\Log\LoggerInterface;

final class ExampleController extends Controller implements AutoRouteController
{
    private GreetingService $greeting;
    private SmartyRenderer $smarty;
    private ThemePageRenderer $theme;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->greeting = module_service('example', 'greeting');
        $this->smarty = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
    }

    public function getIndex(): string
    {
        $this->requireEnabled();

        return $this->page();
    }

    public function getStatus(): ResponseInterface
    {
        $this->requireEnabled();

        return $this->json([
            'available' => true,
            'message' => (string) lang('Example.statusAvailable'),
        ]);
    }

    public function postSubmit(): ResponseInterface|string
    {
        $this->requireEnabled();
        $input = [
            'name' => trim((string) $this->request->getPost('name')),
        ];
        if (!$this->validateData($input, [
            'name' => 'required|max_length[' . $this->greeting->maximumNameLength() . ']',
        ])) {
            $errors = $this->validator->getErrors();
            if ($this->request->isAJAX()) {
                return $this->json([
                    'available' => false,
                    'errors' => $errors,
                ], 422);
            }

            return $this->response
                ->setStatusCode(422)
                ->setBody($this->page($input['name'], '', $errors));
        }

        $message = $this->greeting->greeting($input['name']);
        if ($this->request->isAJAX()) {
            return $this->json([
                'available' => true,
                'message' => $message,
            ]);
        }

        return $this->page($input['name'], $message);
    }

    /** @param array<string, string> $errors */
    private function page(string $name = '', string $message = '', array $errors = []): string
    {
        $content = $this->smarty->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'index.tpl',
            [
                'action' => site_url('example/submit'),
                'statusUrl' => site_url('example/status'),
                'name' => $name,
                'maxNameLength' => $this->greeting->maximumNameLength(),
                'message' => $message,
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => $this->text(),
            ],
        );

        return $this->theme->render(
            $content,
            (string) lang('Example.title'),
            $this->request->getLocale(),
            styles: ['css/example.css'],
            scripts: ['js/example.js'],
        );
    }

    /** @param array<string, mixed> $payload */
    private function json(array $payload, int $status = 200): ResponseInterface
    {
        $payload['csrf'] = [
            'name' => csrf_token(),
            'hash' => csrf_hash(),
        ];

        return $this->response
            ->setStatusCode($status)
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setJSON($payload, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES);
    }

    private function requireEnabled(): void
    {
        if (!$this->greeting->enabled()) {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'title',
            'intro',
            'name',
            'nameHelp',
            'submit',
            'checkingStatus',
            'statusUnavailable',
        ];

        return array_combine(
            $keys,
            array_map(
                static fn (string $key): string => (string) lang('Example.' . $key),
                $keys,
            ),
        );
    }
}
