<?php

declare(strict_types=1);

namespace Modules\Auth\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Site;
use FusionGen\Captcha\CaptchaManager;
use FusionGen\Captcha\FusionCaptchaChallenge;
use FusionGen\Captcha\FusionCaptchaRateLimitException;
use Psr\Log\LoggerInterface;
use Throwable;

/** Same-origin AJAX endpoints for the local proof-of-work CAPTCHA. */
final class FusionCaptchaController extends Controller
{
    private Site $site;
    private CaptchaManager $manager;
    private FusionCaptchaChallenge $captcha;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->site = config(Site::class);
        $this->manager = service('captchaManager');
        $this->captcha = service('fusionCaptchaChallenge');
        $this->response
            ->setHeader('Cache-Control', 'no-store, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('X-Content-Type-Options', 'nosniff');
    }

    public function challenge(): ResponseInterface
    {
        if (!$this->available()) {
            return $this->response->setStatusCode(404);
        }

        $input = ['action' => trim((string) $this->request->getPost('action'))];
        if (!$this->validateData($input, $this->actionRules())) {
            return $this->json(422, ['error' => 'invalid_request']);
        }

        try {
            $challenge = $this->captcha->issue(
                $input['action'],
                $this->request->getIPAddress(),
                $this->request->getHeaderLine('User-Agent'),
            );
        } catch (FusionCaptchaRateLimitException) {
            return $this->rateLimited();
        } catch (Throwable $exception) {
            log_message('error', 'FusionCaptcha challenge creation failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->json(503, ['error' => 'unavailable']);
        }
        if ($challenge === null) {
            return $this->json(422, ['error' => 'invalid_request']);
        }

        return $this->json(200, ['challenge' => $challenge]);
    }

    public function redeem(): ResponseInterface
    {
        if (!$this->available()) {
            return $this->response->setStatusCode(404);
        }

        $input = [
            'action' => trim((string) $this->request->getPost('action')),
            'id' => trim((string) $this->request->getPost('id')),
            'nonce' => trim((string) $this->request->getPost('nonce')),
        ];
        $rules = $this->actionRules() + [
            'id' => 'required|regex_match[/^[A-Za-z0-9_-]{43}$/D]',
            'nonce' => 'required|integer|greater_than_equal_to[0]'
                . '|less_than_equal_to[4294967295]',
        ];
        if (!$this->validateData($input, $rules)) {
            return $this->json(422, ['error' => 'invalid_request']);
        }

        try {
            $token = $this->captcha->redeem(
                $input['id'],
                $input['nonce'],
                $input['action'],
                $this->request->getIPAddress(),
                $this->request->getHeaderLine('User-Agent'),
            );
        } catch (FusionCaptchaRateLimitException) {
            return $this->rateLimited();
        } catch (Throwable $exception) {
            log_message('error', 'FusionCaptcha challenge redemption failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->json(503, ['error' => 'unavailable']);
        }
        if ($token === null) {
            return $this->json(422, ['error' => 'invalid_solution']);
        }

        return $this->json(200, ['token' => $token, 'tokenExpiresIn' => $this->site->fusionCaptchaTokenTtl]);
    }

    private function available(): bool
    {
        return $this->site->useCaptcha
            && $this->manager->provider() === CaptchaManager::FUSION;
    }

    /** @return array<string, string> */
    private function actionRules(): array
    {
        return [
            'action' => 'required|regex_match[/^[a-z][a-z0-9_]{1,31}$/D]',
        ];
    }

    /** @param array<string, mixed> $data */
    private function json(int $status, array $data): ResponseInterface
    {
        return $this->response
            ->setStatusCode($status)
            ->setJSON($this->payload($data));
    }

    private function rateLimited(): ResponseInterface
    {
        return $this->response
            ->setHeader('Retry-After', '60')
            ->setStatusCode(429)
            ->setJSON($this->payload(['error' => 'rate_limited']));
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function payload(array $data): array
    {
        return $data + [
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ];
    }
}
