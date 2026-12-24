<?php

namespace Modules\Donate\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\HTTP\CURLRequest;
use Modules\Donate\Domain\DonationPackage;
use Modules\Donate\Domain\GatewayCapture;
use Modules\Donate\Domain\GatewayCheckout;
use RuntimeException;
use Throwable;

/** Small, dependency-free PayPal Orders v2 client with strict response verification. */
final class PayPalApiClient
{
    private const MAX_RESPONSE_BYTES = 1048576;

    private readonly string $baseUrl;

    /** @param array<string, mixed> $configuration */
    public function __construct(
        private readonly CURLRequest $http,
        private readonly CacheInterface $cache,
        private readonly array $configuration,
    ) {
        $mode = $configuration['mode'] ?? null;
        if (!is_string($mode) || !in_array($mode, ['sandbox', 'live'], true)) {
            throw new RuntimeException('PayPal mode must be sandbox or live.');
        }

        $this->baseUrl = $mode === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    public function isEnabled(): bool
    {
        return ($this->configuration['enabled'] ?? false) === true
            && $this->credential('client_id') !== ''
            && $this->credential('client_secret') !== '';
    }

    public function currency(): string
    {
        $currency = strtoupper(trim((string) ($this->configuration['currency'] ?? '')));
        if (preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            throw new RuntimeException('PayPal currency must be a three-letter ISO currency code.');
        }

        return $currency;
    }

    public function currencySign(): string
    {
        $sign = trim((string) ($this->configuration['currency_sign'] ?? ''));

        return $sign === '' ? $this->currency() : mb_substr($sign, 0, 8);
    }

    public function createOrder(
        string $reference,
        DonationPackage $package,
        string $description,
        string $returnUrl,
        string $cancelUrl,
    ): GatewayCheckout {
        $payload = $this->authorizedRequest('POST', '/v2/checkout/orders', [
            'headers' => ['PayPal-Request-Id' => substr($reference, 0, 38)],
            'json' => [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => $reference,
                    'custom_id' => $reference,
                    'description' => mb_substr($description, 0, 127),
                    'amount' => [
                        'currency_code' => $this->currency(),
                        'value' => $package->decimalAmount(),
                    ],
                ]],
                'application_context' => [
                    'user_action' => 'PAY_NOW',
                    'return_url' => $this->httpsOrLocalUrl($returnUrl),
                    'cancel_url' => $this->httpsOrLocalUrl($cancelUrl),
                ],
            ],
        ]);

        $orderId = $this->identifier($payload['id'] ?? null, 'PayPal order');
        $approvalUrl = '';
        foreach ($payload['links'] ?? [] as $link) {
            if (is_array($link) && ($link['rel'] ?? null) === 'approve' && is_string($link['href'] ?? null)) {
                $approvalUrl = $link['href'];
                break;
            }
        }
        if (!$this->isApprovalUrl($approvalUrl)) {
            throw new RuntimeException('PayPal returned an unsafe approval URL.');
        }

        return new GatewayCheckout($orderId, $approvalUrl);
    }

    public function captureOrder(string $orderId, string $requestId): GatewayCapture
    {
        $orderId = $this->identifier($orderId, 'PayPal order');
        try {
            $payload = $this->authorizedRequest(
                'POST',
                '/v2/checkout/orders/' . rawurlencode($orderId) . '/capture',
                [
                    'headers' => [
                        'PayPal-Request-Id' => substr($requestId, 0, 38),
                        'Prefer' => 'return=representation',
                    ],
                    'json' => new \stdClass(),
                ],
            );
        } catch (PayPalHttpException $exception) {
            if ($exception->statusCode !== 422) {
                throw $exception;
            }

            return $this->completedOrder($orderId);
        }

        if (($payload['id'] ?? null) !== $orderId || ($payload['status'] ?? null) !== 'COMPLETED') {
            throw new RuntimeException('Unexpected PayPal capture response.');
        }

        // Even a successful capture can omit purchase-unit metadata. Never repeat the POST.
        return $this->completedOrder($orderId);
    }

    public function completedOrder(string $orderId): GatewayCapture
    {
        $orderId = $this->identifier($orderId, 'PayPal order');
        return $this->captureFromOrder($this->authorizedRequest(
            'GET',
            '/v2/checkout/orders/' . rawurlencode($orderId),
        ), $orderId);
    }

    /** @param array<string, string> $headers
     *  @param array<string, mixed> $event
     */
    public function verifyWebhook(array $headers, array $event): bool
    {
        $webhookId = $this->credential('webhook_id');
        if (preg_match('/^[A-Za-z0-9._-]{3,50}$/D', $webhookId) !== 1) {
            return false;
        }
        foreach (['transmission_id', 'transmission_time', 'cert_url', 'auth_algo', 'transmission_sig'] as $field) {
            if (($headers[$field] ?? '') === '') {
                return false;
            }
        }
        if (
            preg_match('/^[A-Za-z0-9._-]{3,50}$/D', $headers['transmission_id']) !== 1
            || strlen($headers['transmission_time']) > 100
            || strtotime($headers['transmission_time']) === false
            || $headers['auth_algo'] !== 'SHA256withRSA'
            || preg_match('/^[A-Za-z0-9+\/=]{32,500}$/D', $headers['transmission_sig']) !== 1
            || strlen($headers['cert_url']) > 500
            || !$this->isCertificateUrl($headers['cert_url'])
        ) {
            return false;
        }

        $payload = $this->authorizedRequest('POST', '/v1/notifications/verify-webhook-signature', [
            'json' => [
                'transmission_id' => $headers['transmission_id'],
                'transmission_time' => $headers['transmission_time'],
                'cert_url' => $headers['cert_url'],
                'auth_algo' => $headers['auth_algo'],
                'transmission_sig' => $headers['transmission_sig'],
                'webhook_id' => $webhookId,
                'webhook_event' => $event,
            ],
        ]);

        return ($payload['verification_status'] ?? null) === 'SUCCESS';
    }

    /** @param array<string, mixed> $resource */
    public function captureFromWebhook(array $resource): GatewayCapture
    {
        if (($resource['status'] ?? null) !== 'COMPLETED') {
            throw new RuntimeException('The PayPal capture is not completed.');
        }
        $orderId = $resource['supplementary_data']['related_ids']['order_id'] ?? null;
        $transactionId = $resource['id'] ?? null;
        $amount = is_array($resource['amount'] ?? null) ? $resource['amount'] : [];
        $capture = $this->completedOrder($this->identifier($orderId, 'PayPal order'));
        if (
            $capture->transactionId !== $this->identifier($transactionId, 'PayPal capture')
            || $capture->amountMinor !== $this->minorUnits((string) ($amount['value'] ?? ''))
            || $capture->currency !== $this->currencyCode($amount['currency_code'] ?? null)
            || (isset($resource['custom_id']) && $resource['custom_id'] !== $capture->reference)
        ) {
            throw new RuntimeException('PayPal webhook does not match the completed order.');
        }

        return $capture;
    }

    /** @param array<string, mixed> $options
     *  @return array<string, mixed>
     */
    private function authorizedRequest(string $method, string $path, array $options = []): array
    {
        if (!$this->isEnabled()) {
            throw new RuntimeException('PayPal is not configured.');
        }
        $options['headers'] = array_merge(
            ['Authorization' => 'Bearer ' . $this->accessToken()],
            is_array($options['headers'] ?? null) ? $options['headers'] : [],
        );

        return $this->request($method, $path, $options);
    }

    private function accessToken(): string
    {
        $cacheKey = 'donate_paypal_oauth_' . hash(
            'sha256',
            (string) $this->configuration['mode'] . ':' . $this->credential('client_id'),
        );
        $cached = $this->cache->get($cacheKey);
        if (is_string($cached) && $cached !== '' && strlen($cached) <= 4096) {
            return $cached;
        }

        $payload = $this->request('POST', '/v1/oauth2/token', [
            'auth' => [$this->credential('client_id'), $this->credential('client_secret'), 'basic'],
            'form_params' => ['grant_type' => 'client_credentials'],
        ]);
        $token = $payload['access_token'] ?? null;
        if (!is_string($token) || $token === '' || strlen($token) > 4096) {
            throw new RuntimeException('PayPal did not return a usable access token.');
        }
        $expiresIn = filter_var($payload['expires_in'] ?? null, FILTER_VALIDATE_INT);
        $lifetime = $expiresIn === false ? 300 : max(1, min($expiresIn - 60, 28800));
        $this->cache->save($cacheKey, $token, $lifetime);

        return $token;
    }

    /** @param array<string, mixed> $options
     *  @return array<string, mixed>
     */
    private function request(string $method, string $path, array $options = []): array
    {
        $options += [
            'connect_timeout' => 5,
            'timeout' => 20,
            'http_errors' => false,
            'verify' => true,
            'allow_redirects' => false,
        ];
        $options['headers'] = array_merge(
            ['Accept' => 'application/json', 'Accept-Language' => 'en_US'],
            is_array($options['headers'] ?? null) ? $options['headers'] : [],
        );

        try {
            $response = $this->http->request($method, $this->baseUrl . $path, $options);
        } catch (Throwable $exception) {
            throw new RuntimeException('PayPal is currently unavailable.', 0, $exception);
        }
        $contentType = strtolower(trim(explode(
            ';',
            $response->getHeaderLine('Content-Type'),
            2,
        )[0]));
        if ($contentType !== 'application/json') {
            throw new RuntimeException('PayPal returned an invalid response type.');
        }
        $body = (string) $response->getBody();
        if (strlen($body) > self::MAX_RESPONSE_BYTES) {
            throw new RuntimeException('PayPal returned an oversized response.');
        }
        try {
            $payload = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new RuntimeException('PayPal returned an invalid response.', 0, $exception);
        }
        if (!is_array($payload)) {
            throw new RuntimeException('PayPal returned an invalid response.');
        }
        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw new PayPalHttpException($response->getStatusCode());
        }

        return $payload;
    }

    /** @param array<string, mixed> $payload */
    private function captureFromOrder(array $payload, string $expectedOrderId): GatewayCapture
    {
        if (($payload['status'] ?? null) !== 'COMPLETED') {
            throw new RuntimeException('The PayPal order is not completed.');
        }
        $orderId = $this->identifier($payload['id'] ?? null, 'PayPal order');
        if (!hash_equals($expectedOrderId, $orderId)) {
            throw new RuntimeException('PayPal returned a different order.');
        }
        if (count($payload['purchase_units'] ?? []) !== 1
            || count($payload['purchase_units'][0]['payments']['captures'] ?? []) !== 1) {
            throw new RuntimeException('Expected exactly one PayPal purchase unit and capture.');
        }
        $unit = is_array($payload['purchase_units'][0] ?? null) ? $payload['purchase_units'][0] : [];
        $capture = is_array($unit['payments']['captures'][0] ?? null) ? $unit['payments']['captures'][0] : [];
        if (($capture['status'] ?? null) !== 'COMPLETED') {
            throw new RuntimeException('The PayPal capture is not completed.');
        }
        $amount = is_array($capture['amount'] ?? null) ? $capture['amount'] : [];
        $reference = $this->reference($unit['custom_id'] ?? $capture['custom_id'] ?? $unit['reference_id'] ?? '');
        if (isset($capture['custom_id']) && $capture['custom_id'] !== $reference) {
            throw new RuntimeException('Conflicting PayPal donation references.');
        }
        $email = null;
        foreach ([$payload['payer']['email_address'] ?? null, $payload['payment_source']['paypal']['email_address'] ?? null] as $value) {
            if (is_string($value) && strlen(trim($value)) <= 254 && filter_var(trim($value), FILTER_VALIDATE_EMAIL)) {
                $email = trim($value);
                break;
            }
        }

        return new GatewayCapture(
            $orderId,
            $this->identifier($capture['id'] ?? null, 'PayPal capture'),
            $this->minorUnits((string) ($amount['value'] ?? '')),
            $this->currencyCode($amount['currency_code'] ?? null),
            $reference,
            $email,
        );
    }

    private function credential(string $key): string
    {
        $credential = is_string($this->configuration[$key] ?? null)
            ? trim($this->configuration[$key])
            : '';
        if (strlen($credential) > 4096) {
            return '';
        }

        return $credential;
    }

    private function identifier(mixed $value, string $label): string
    {
        if (!is_string($value) || preg_match('/^[A-Za-z0-9._-]{3,191}$/', $value) !== 1) {
            throw new RuntimeException($label . ' identifier is invalid.');
        }

        return $value;
    }

    private function reference(mixed $value): string
    {
        if (!is_string($value) || preg_match('/^[a-f0-9]{64}$/', $value) !== 1) {
            throw new RuntimeException('PayPal donation reference is invalid.');
        }

        return $value;
    }

    private function currencyCode(mixed $value): string
    {
        if (!is_string($value) || preg_match('/^[A-Z]{3}$/', $value) !== 1) {
            throw new RuntimeException('PayPal returned an invalid currency.');
        }

        return $value;
    }

    private function minorUnits(string $amount): int
    {
        if (preg_match('/^(0|[1-9]\d*)(?:\.(\d{1,2}))?$/', $amount, $matches) !== 1) {
            throw new RuntimeException('PayPal returned an invalid amount.');
        }
        $minor = ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '', 2, '0');
        if ($minor <= 0) {
            throw new RuntimeException('PayPal returned an invalid amount.');
        }

        return $minor;
    }

    private function isApprovalUrl(string $url): bool
    {
        $parts = $this->httpsUrlParts($url);
        if ($parts === null || $this->hasAuthorityOverrides($parts)) {
            return false;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $expected = ($this->configuration['mode'] ?? null) === 'live'
            ? 'www.paypal.com'
            : 'www.sandbox.paypal.com';

        return $host === $expected;
    }

    private function isCertificateUrl(string $url): bool
    {
        $parts = $this->httpsUrlParts($url);
        if ($parts === null || $this->hasAuthorityOverrides($parts)) {
            return false;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));

        return in_array($host, ['api.paypal.com', 'api.sandbox.paypal.com'], true);
    }

    private function httpsOrLocalUrl(string $url): string
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new RuntimeException('PayPal callback URL is invalid.');
        }

        $parts = parse_url($url);
        if (!is_array($parts) || $this->hasCredentialsOrFragment($parts)) {
            throw new RuntimeException('PayPal callback URL is invalid.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        $local = $scheme === 'http'
            && in_array($host, ['localhost', '127.0.0.1', '::1'], true);
        if ($scheme !== 'https' && !$local) {
            throw new RuntimeException('PayPal callback URLs must use HTTPS.');
        }

        return $url;
    }

    /** @return array<string, int|string>|null */
    private function httpsUrlParts(string $url): ?array
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($url);
        if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            return null;
        }

        return $parts;
    }

    /** @param array<string, int|string> $parts */
    private function hasAuthorityOverrides(array $parts): bool
    {
        return $this->hasCredentialsOrFragment($parts)
            || array_key_exists('port', $parts);
    }

    /** @param array<string, int|string> $parts */
    private function hasCredentialsOrFragment(array $parts): bool
    {
        return array_key_exists('user', $parts)
            || array_key_exists('pass', $parts)
            || array_key_exists('fragment', $parts);
    }
}
