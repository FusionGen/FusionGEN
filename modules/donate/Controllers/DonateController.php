<?php

namespace Modules\Donate\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Identity\IdentityService;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemePageRenderer;
use Modules\Donate\Gateways\GatewayRegistry;
use Modules\Donate\Infrastructure\DonationPackageRepository;
use Modules\Donate\Services\DonationService;
use Psr\Log\LoggerInterface;
use Throwable;

final class DonateController extends Controller
{
    private IdentityService $identity;
    private DonationService $donations;
    private DonationPackageRepository $packages;
    private GatewayRegistry $gateways;
    private SmartyRenderer $renderer;
    private ThemePageRenderer $theme;
    private string $defaultGateway;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->response->setHeader('Cache-Control', 'private, no-store, max-age=0');
        $this->identity = service('identity');
        $this->donations = module_service('donate', 'donationService');
        $this->packages = module_service('donate', 'packages');
        $this->gateways = module_service('donate', 'gateways');
        $this->renderer = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
        /** @var array<string, mixed> $configuration */
        $configuration = require dirname(__DIR__)
            . DIRECTORY_SEPARATOR
            . 'Config'
            . DIRECTORY_SEPARATOR
            . 'Donation.php';
        $defaultGateway = $configuration['default_gateway'] ?? 'paypal';
        $this->defaultGateway = is_string($defaultGateway)
            && preg_match('/^[a-z][a-z0-9_-]{0,31}$/', $defaultGateway) === 1
            ? $defaultGateway
            : 'paypal';
    }

    public function index(): string
    {
        $gatewayOptions = $this->gateways->enabledOptions();
        $enabledGateways = array_column($gatewayOptions, 'slug');
        if (!in_array($this->defaultGateway, $enabledGateways, true) && $enabledGateways !== []) {
            $this->defaultGateway = $enabledGateways[0];
        }
        $packages = array_map(
            static fn ($package): array => [
                'id' => $package->id,
                'price' => $package->decimalAmount(),
                'points' => $package->points,
            ],
            $this->packages->all(),
        );
        $methods = array_map(fn (array $gateway): array => [
            ...$gateway,
            'selected' => $gateway['slug'] === $this->defaultGateway,
            'payText' => (string) lang('Donate.pay', [$gateway['name']]),
            'processingText' => (string) lang('Donate.processing', [$gateway['name']]),
            'packages' => $packages,
        ], $gatewayOptions);
        $status = (string) $this->request->getGet('status');
        if (!$this->validateData(['status' => $status], [
            'status' => 'permit_empty|in_list[success,pending,cancelled,error]',
        ])) {
            $status = '';
        }
        $errorMessage = (string) service('session')->getFlashdata('donate_error');
        if ($errorMessage === '') {
            $errorMessage = (string) lang('Donate.error');
        }

        $content = $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'donate.tpl', [
            'methods' => $methods,
            'hasMethods' => $methods !== [] && $packages !== [],
            'status' => $status,
            'errorMessage' => $errorMessage,
            'checkoutUrl' => site_url('donate/checkout'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'text' => $this->text([
                'title', 'intro', 'points', 'noMethods', 'success', 'pending',
                'cancelled', 'processing', 'checkoutFailed',
            ]),
        ]);

        return $this->theme->render(
            $content,
            (string) lang('Donate.title'),
            $this->request->getLocale(),
            styles: 'css/donate.css',
            scripts: 'js/donate.js',
        );
    }

    public function checkout(): ResponseInterface|string
    {
        $enabledGateways = $this->gateways->enabledSlugs();
        if ($enabledGateways === []) {
            return $this->checkoutError(503, (string) lang('Donate.noMethods'));
        }
        $input = [
            'gateway' => (string) ($this->request->getPost('gateway') ?: $this->defaultGateway),
            'package' => (string) $this->request->getPost('package'),
        ];
        if (!$this->validateData($input, [
            'gateway' => 'required|in_list[' . implode(',', $enabledGateways) . ']',
            'package' => 'required|is_natural_no_zero|max_length[10]',
        ])) {
            return $this->checkoutError(422, (string) lang('Donate.invalidPackage'));
        }
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->checkoutError(401, (string) lang('Donate.authenticationRequired'));
        }
        $throttleKey = 'donate_checkout_' . hash(
            'sha256',
            $principal->accountId . '|' . $this->request->getIPAddress(),
        );
        if (!service('throttler')->check($throttleKey, 10, 60)) {
            return $this->checkoutError(429, (string) lang('Donate.rateLimited'))
                ->setHeader('Retry-After', (string) max(1, (int) ceil(service('throttler')->getTokenTime())));
        }

        try {
            $checkout = $this->donations->start(
                $principal->accountId,
                (int) $input['package'],
                $input['gateway'],
                site_url('donate/return/' . rawurlencode($input['gateway'])),
                site_url('donate/cancel/' . rawurlencode($input['gateway'])),
                $principal->username,
                $this->request->getLocale(),
            );
        } catch (Throwable $exception) {
            log_message('error', 'Donation checkout creation failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->checkoutError(502, (string) lang('Donate.checkoutFailed'));
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'approvalUrl' => $checkout->approvalUrl,
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $this->response->redirect($checkout->approvalUrl);
    }

    public function gatewayReturn(string $gateway): ResponseInterface
    {
        $input = [
            'gateway' => $gateway,
            'reference' => (string) $this->request->getGet('reference'),
            'token' => (string) $this->request->getGet('token'),
        ];
        if (!$this->validateData($input, [
            'gateway' => 'required|max_length[32]|regex_match[/^[a-z][a-z0-9_-]{0,31}$/]',
            'reference' => 'required|exact_length[64]|alpha_numeric',
            'token' => 'permit_empty|max_length[191]|regex_match[/^[A-Za-z0-9._-]+$/]',
        ])) {
            return $this->response->redirect(site_url('donate?status=error'));
        }
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->redirect(site_url('login'));
        }

        try {
            $completed = $this->donations->completeForAccount(
                $principal->accountId,
                $input['gateway'],
                $input['reference'],
                $input['token'],
            );
        } catch (Throwable $exception) {
            log_message('error', 'Donation completion failed for gateway {gateway}: {message}', [
                'gateway' => $input['gateway'],
                'message' => $exception->getMessage(),
            ]);

            return $this->response->redirect(site_url('donate?status=error'));
        }

        return $this->response->redirect(site_url(
            'donate?status=' . ($completed ? 'success' : 'pending'),
        ));
    }

    public function gatewayCancel(string $gateway): ResponseInterface
    {
        $input = [
            'gateway' => $gateway,
            'reference' => (string) $this->request->getGet('reference'),
            'token' => (string) $this->request->getGet('token'),
        ];
        $principal = $this->identity->current();
        if ($principal !== null && $this->validateData($input, [
            'gateway' => 'required|max_length[32]|regex_match[/^[a-z][a-z0-9_-]{0,31}$/]',
            'reference' => 'required|exact_length[64]|alpha_numeric',
            'token' => 'permit_empty|max_length[191]|regex_match[/^[A-Za-z0-9._-]+$/]',
        ])) {
            $this->donations->cancelForAccount(
                $principal->accountId,
                $input['gateway'],
                $input['reference'],
                $input['token'],
            );
        }

        return $this->response->redirect(site_url('donate?status=cancelled'));
    }

    private function checkoutError(int $status, string $message): ResponseInterface
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode($status)->setJSON([
                'error' => $message,
                'csrfHash' => csrf_hash(),
            ]);
        }

        service('session')->setFlashdata('donate_error', $message);

        return $this->response->redirect(site_url('donate?status=error'));
    }

    /** @param list<string> $keys
     *  @return array<string, string>
     */
    private function text(array $keys): array
    {
        return array_combine(
            $keys,
            array_map(static fn (string $key): string => (string) lang('Donate.' . $key), $keys),
        );
    }
}
