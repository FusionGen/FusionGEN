<?php

namespace Modules\Donate\Infrastructure;

use CodeIgniter\HTTP\CURLRequest;
use Modules\Donate\Domain\DonationPackage;
use Modules\Donate\Domain\GatewayCapture;
use Modules\Donate\Domain\GatewayCheckout;
use RuntimeException;
use Throwable;

/** Minimal Stripe Checkout client with fixed endpoints and strict response validation. */
final class StripeApiClient
{
    private const BASE_URL = 'https://api.stripe.com';
    private const MAX_RESPONSE_BYTES = 1_048_576;

    /** @param array<string, mixed> $configuration */
    public function __construct(
        private readonly CURLRequest $http,
        private readonly array $configuration,
    ) {
    }

    public function isEnabled(): bool
    {
        return ($this->configuration['enabled'] ?? null) === true
            && preg_match('/^sk_(?:test|live)_[A-Za-z0-9_]{8,4000}$/D', $this->credential('secret_key')) === 1
            && preg_match('/^whsec_[A-Za-z0-9_+\/=.-]{8,4000}$/D', $this->credential('webhook_secret')) === 1
            && preg_match('/^[A-Z]{3}$/D', $this->currency()) === 1;
    }

    public function currency(): string
    {
        $currency = $this->configuration['currency'] ?? '';

        return is_string($currency) ? strtoupper(trim($currency)) : '';
    }

    public function currencySign(): string
    {
        $sign = $this->configuration['currency_sign'] ?? '';

        return is_string($sign) ? mb_substr($sign, 0, 8) : '';
    }

    public function createSession(
        string $reference,
        DonationPackage $package,
        string $description,
        string $returnUrl,
        string $cancelUrl,
    ): GatewayCheckout {
        $this->assertReference($reference);
        if ($package->amountMinor <= 0) {
            throw new RuntimeException('Stripe checkout amount is invalid.');
        }
        $successUrl = $this->callbackUrl($returnUrl) . '&token={CHECKOUT_SESSION_ID}';
        $payload = $this->request('POST', '/v1/checkout/sessions', [
            'headers' => ['Idempotency-Key' => $reference],
            'form_params' => [
                'mode' => 'payment',
                'client_reference_id' => $reference,
                'success_url' => $successUrl,
                'cancel_url' => $this->callbackUrl($cancelUrl),
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => strtolower($this->currency()),
                        'unit_amount' => $package->amountMinor,
                        'product_data' => ['name' => mb_substr($description, 0, 255)],
                    ],
                ]],
                'metadata' => ['fusiongen_reference' => $reference],
                'payment_intent_data' => [
                    'metadata' => ['fusiongen_reference' => $reference],
                ],
            ],
        ]);

        $sessionId = $this->identifier($payload['id'] ?? null, 'Stripe Checkout Session');
        $approvalUrl = is_string($payload['url'] ?? null) ? $payload['url'] : '';
        if (!$this->isCheckoutUrl($approvalUrl)) {
            throw new RuntimeException('Stripe returned an unsafe Checkout URL.');
        }

        return new GatewayCheckout($sessionId, $approvalUrl);
    }

    public function captureSession(string $sessionId): GatewayCapture
    {
        $sessionId = $this->identifier($sessionId, 'Stripe Checkout Session');
        $payload = $this->request(
            'GET',
            '/v1/checkout/sessions/' . rawurlencode($sessionId),
        );
        if (($payload['status'] ?? null) !== 'complete' || ($payload['payment_status'] ?? null) !== 'paid') {
            throw new RuntimeException('The Stripe Checkout Session is not paid.');
        }
        $returnedId = $this->identifier($payload['id'] ?? null, 'Stripe Checkout Session');
        if (!hash_equals($sessionId, $returnedId)) {
            throw new RuntimeException('Stripe returned a different Checkout Session.');
        }
        $amount = filter_var($payload['amount_total'] ?? null, FILTER_VALIDATE_INT);
        if ($amount === false || $amount <= 0) {
            throw new RuntimeException('Stripe returned an invalid payment amount.');
        }
        $currency = is_string($payload['currency'] ?? null)
            ? strtoupper($payload['currency'])
            : '';
        if (preg_match('/^[A-Z]{3}$/D', $currency) !== 1) {
            throw new RuntimeException('Stripe returned an invalid currency.');
        }
        $reference = $payload['client_reference_id'] ?? null;
        $this->assertReference($reference);
        $email = $payload['customer_details']['email'] ?? $payload['customer_email'] ?? null;
        $email = is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            ? mb_substr($email, 0, 254)
            : null;

        return new GatewayCapture(
            $returnedId,
            $this->identifier($payload['payment_intent'] ?? null, 'Stripe PaymentIntent'),
            $amount,
            $currency,
            $reference,
            $email,
        );
    }

    public function verifyWebhook(string $rawBody, string $signatureHeader): bool
    {
        $secret = $this->credential('webhook_secret');
        if ($secret === '' || strlen($signatureHeader) > 4096) {
            return false;
        }
        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $signatureHeader) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($key === 'v1' && preg_match('/^[a-f0-9]{64}$/D', $value) === 1) {
                $signatures[] = $value;
            }
        }
        $tolerance = filter_var($this->configuration['webhook_tolerance'] ?? 300, FILTER_VALIDATE_INT);
        if (
            $timestamp === null
            || $signatures === []
            || $tolerance === false
            || $tolerance < 30
            || $tolerance > 900
            || abs(time() - $timestamp) > $tolerance
        ) {
            return false;
        }
        $expected = hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, mixed> $options
     *  @return array<string, mixed>
     */
    private function request(string $method, string $path, array $options = []): array
    {
        if (!$this->isEnabled()) {
            throw new RuntimeException('Stripe is not configured.');
        }
        $options += [
            'connect_timeout' => 5,
            'timeout' => 20,
            'http_errors' => false,
            'verify' => true,
            'allow_redirects' => false,
        ];
        $options['headers'] = array_merge([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->credential('secret_key'),
        ], is_array($options['headers'] ?? null) ? $options['headers'] : []);
        try {
            $response = $this->http->request($method, self::BASE_URL . $path, $options);
        } catch (Throwable $exception) {
            throw new RuntimeException('Stripe is currently unavailable.', 0, $exception);
        }
        if (strtolower(trim(explode(';', $response->getHeaderLine('Content-Type'), 2)[0])) !== 'application/json') {
            throw new RuntimeException('Stripe returned an invalid response type.');
        }
        $body = (string) $response->getBody();
        if (strlen($body) > self::MAX_RESPONSE_BYTES) {
            throw new RuntimeException('Stripe returned an oversized response.');
        }
        try {
            $payload = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new RuntimeException('Stripe returned an invalid response.', 0, $exception);
        }
        if (!is_array($payload) || $response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw new RuntimeException('Stripe rejected the payment request.');
        }

        return $payload;
    }

    private function credential(string $key): string
    {
        $value = $this->configuration[$key] ?? null;

        return is_string($value) && strlen($value) <= 4096 ? trim($value) : '';
    }

    private function identifier(mixed $value, string $label): string
    {
        if (!is_string($value) || preg_match('/^[A-Za-z0-9._-]{1,191}$/D', $value) !== 1) {
            throw new RuntimeException($label . ' identifier is invalid.');
        }

        return $value;
    }

    private function assertReference(mixed $reference): void
    {
        if (!is_string($reference) || preg_match('/^[a-f0-9]{64}$/D', $reference) !== 1) {
            throw new RuntimeException('Stripe donation reference is invalid.');
        }
    }

    private function callbackUrl(string $url): string
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new RuntimeException('Stripe callback URL is invalid.');
        }
        $parts = parse_url($url);
        if (
            !is_array($parts)
            || array_key_exists('user', $parts)
            || array_key_exists('pass', $parts)
            || array_key_exists('fragment', $parts)
        ) {
            throw new RuntimeException('Stripe callback URL is invalid.');
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        $local = $scheme === 'http' && in_array($host, ['localhost', '127.0.0.1', '::1'], true);
        if ($scheme !== 'https' && !$local) {
            throw new RuntimeException('Stripe callback URLs must use HTTPS.');
        }

        return $url;
    }

    private function isCheckoutUrl(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $parts = parse_url($url);

        return is_array($parts)
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && strtolower((string) ($parts['host'] ?? '')) === 'checkout.stripe.com'
            && !array_key_exists('user', $parts)
            && !array_key_exists('pass', $parts)
            && !array_key_exists('port', $parts);
    }
}
