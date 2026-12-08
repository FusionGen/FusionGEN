<?php

declare(strict_types=1);

namespace Modules\Example\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Modules\ModuleConfigurationManager;
use Modules\Admin\Services\AdminPageRenderer;
use Psr\Log\LoggerInterface;
use RuntimeException;

final class ExampleAdminController extends Controller
{
    private ModuleConfigurationManager $configuration;
    private AdminPageRenderer $renderer;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->configuration = service('moduleConfiguration');
        $this->renderer = module_service('admin', 'pageRenderer');
    }

    public function index(): string
    {
        return $this->form();
    }

    public function save(): ResponseInterface|string
    {
        $input = [
            'enabled' => (string) $this->request->getPost('enabled'),
            'max_name_length' => (string) $this->request->getPost('max_name_length'),
        ];
        if (!$this->validateData($input, [
            'enabled' => 'required|in_list[0,1]',
            'max_name_length' => 'required|integer|greater_than_equal_to[2]|less_than_equal_to[80]',
        ])) {
            return $this->response
                ->setStatusCode(422)
                ->setBody($this->form($input, $this->validator->getErrors()));
        }

        try {
            $this->configuration->save('example', $input);
        } catch (RuntimeException $exception) {
            log_message('error', 'Example configuration save failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->response
                ->setStatusCode(500)
                ->setBody($this->form($input, [
                    'configuration' => (string) lang('Example.saveFailed'),
                ]));
        }

        service('session')->setFlashdata(
            'example_configuration_message',
            (string) lang('Example.saved'),
        );

        return $this->response->redirect(site_url('example/admin'));
    }

    /**
     * @param array<string, string>|null $values
     * @param array<string, string> $errors
     */
    private function form(?array $values = null, array $errors = []): string
    {
        if ($values === null) {
            $configuration = $this->configuration->configuration('example');
            $values = [];
            foreach ($configuration['fields'] as $field) {
                $values[$field['name']] = is_bool($field['value'])
                    ? ($field['value'] ? '1' : '0')
                    : (string) $field['value'];
            }
        }

        $message = (string) service('session')->getFlashdata(
            'example_configuration_message',
        );

        return $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'admin.tpl',
            [
                'action' => site_url('example/admin'),
                'values' => $values,
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'message' => $message,
                'hasMessage' => $message !== '',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => $this->text(),
            ],
            title: (string) lang('Example.adminTitle'),
            locale: $this->request->getLocale(),
        );
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'adminTitle',
            'adminDescription',
            'configEnabled',
            'configMaxNameLength',
            'yes',
            'no',
            'save',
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
