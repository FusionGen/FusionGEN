<?php

declare(strict_types=1);

namespace FusionGen\Captcha;

use CodeIgniter\HTTP\CURLRequest;
use Throwable;

/** Fail-closed HTTPS client for CAPTCHA provider Siteverify endpoints. */
final class HttpCaptchaSiteverifyClient implements CaptchaSiteverifyClient
{
    private const MAX_RESPONSE_BYTES = 65_536;

    public function __construct(private readonly CURLRequest $http)
    {
    }

    public function verify(string $endpoint, array $payload): ?array
    {
        if (!in_array($endpoint, CaptchaManager::SITEVERIFY_ENDPOINTS, true)) {
            return null;
        }

        try {
            $response = $this->http->post($endpoint, [
                'form_params' => $payload,
                'connect_timeout' => 3,
                'timeout' => 7,
                'http_errors' => false,
                'allow_redirects' => false,
                'verify' => true,
                'headers' => ['Accept' => 'application/json'],
            ]);
            if ($response->getStatusCode() !== 200) {
                return null;
            }
            $contentType = strtolower(trim(explode(
                ';',
                $response->getHeaderLine('Content-Type'),
                2,
            )[0]));
            if ($contentType !== 'application/json') {
                return null;
            }

            $body = (string) $response->getBody();
            if ($body === '' || strlen($body) > self::MAX_RESPONSE_BYTES) {
                return null;
            }

            $result = json_decode(
                $body,
                true,
                32,
                JSON_THROW_ON_ERROR,
            );

            return is_array($result) ? $result : null;
        } catch (Throwable $exception) {
            log_message('warning', 'CAPTCHA provider verification failed closed: {type}', [
                'type' => $exception::class,
            ]);

            return null;
        }
    }
}
