<?php

namespace Modules\Donate\Infrastructure;

use CodeIgniter\HTTP\CURLRequest;
use Modules\Donate\Domain\DonationPackage;
use Modules\Donate\Domain\GatewayCapture;
use Modules\Donate\Domain\GatewayCheckout;
use RuntimeException;
use Throwable;

/** SellApp standalone-charge client restricted to documented crypto methods. */
final class SellAppApiClient
{
    private const BASE_URL = 'https://sell.app/api';
    private const MAX_RESPONSE_BYTES = 1_048_576;
    private const CRYPTO_METHODS = [
        'BTCPAY', 'COINBASE', 'LIFI', 'BTC', 'LTC', 'ETH', 'XMR', 'SOL',
        'ADA', 'BNB', 'TRX', 'MATIC', 'ETH_USDT', 'ETH_USDC', 'ETH_UNI',
        'ETH_SHIB', 'ETH_DAI', 'BNB_USDT', 'BNB_USDC', 'TRX_USDT',
        'TRX_USDC', 'SOL_USDT', 'SOL_USDC',
    ];

    /** @param array<string, mixed> $configuration */
    public function __construct(
        private readonly CURLRequest $http,
        private readonly array $configuration,
        private readonly string $webhookUrl,
    ) {
    }

    public function isEnabled(): bool
    {
        return ($this->configuration['enabled'] ?? null) === true
            && strlen($this->credential('api_key')) >= 16
            && strlen($this->credential('webhook_secret')) >= 16
            && preg_match('/^[a-z0-9][a-z0-9-]{0,62}$/D', $this->store()) === 1
            && preg_match('/^[A-Z]{3}$/D', $this->currency()) === 1
            && $this->paymentMethods() !== [];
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

    public function createCharge(
        string $reference,
        DonationPackage $package,
        string $description,
        string $returnUrl,
        string $cancelUrl,
        string $customerEmail,
        string $locale,
    ): GatewayCheckout {
        $this->assertReference($reference);
        if (
            $package->amountMinor <= 0
            || filter_var($customerEmail, FILTER_VALIDATE_EMAIL) === false
        ) {
            throw new RuntimeException('SellApp charge data is invalid.');
        }
        $payload = $this->request('POST', '/v2/charges', [
            'json' => [
                'email' => $customerEmail,
                'return_url' => $this->callbackUrl($returnUrl),
                'cancel_url' => $this->callbackUrl($cancelUrl),
                'webhook' => $this->callbackUrl($this->webhookUrl, false),
                'reference' => $reference,
                'description' => mb_substr($description, 0, 255),
                'currency' => $this->currency(),
                'total' => $package->amountMinor,
                'payment_methods' => $this->paymentMethods(),
                'locale' => preg_match('/^[a-z]{2}(?:-[A-Z]{2})?$/D', $locale) === 1 ? $locale : 'en',
                'metadata' => ['fusiongen_reference' => $reference],
            ],
        ]);
        $charge = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $chargeId = $this->chargeId($charge['id'] ?? null);
        $approvalUrl = is_string($charge['url'] ?? null) ? $charge['url'] : '';
        if (($charge['status'] ?? null) !== 'PENDING' || !$this->isCheckoutUrl($approvalUrl)) {
            throw new RuntimeException('SellApp returned an invalid charge.');
        }

        return new GatewayCheckout($chargeId, $approvalUrl);
    }

    public function verifyWebhook(
        string $rawBody,
        string $webhookId,
        string $timestamp,
        string $standardSignature,
        string $legacySignature,
    ): bool {
        $secret = $this->credential('webhook_secret');
        if ($secret === '') {
            return false;
        }
        if ($webhookId !== '' || $timestamp !== '' || $standardSignature !== '') {
            if (
                preg_match('/^[A-Za-z0-9._-]{1,128}$/D', $webhookId) !== 1
                || !ctype_digit($timestamp)
                || strlen($standardSignature) > 4096
            ) {
                return false;
            }
            $tolerance = filter_var($this->configuration['webhook_tolerance'] ?? 300, FILTER_VALIDATE_INT);
            if (
                $tolerance === false
                || $tolerance < 30
                || $tolerance > 900
                || abs(time() - (int) $timestamp) > $tolerance
            ) {
                return false;
            }
            $expected = hash_hmac('sha256', $webhookId . '.' . $timestamp . '.' . $rawBody, $secret, true);
            foreach (preg_split('/\s+/', trim($standardSignature)) ?: [] as $candidate) {
                if (!str_starts_with($candidate, 'v1,')) {
                    continue;
                }
                $decoded = base64_decode(substr($candidate, 3), true);
                if (is_string($decoded) && hash_equals($expected, $decoded)) {
                    return true;
                }
            }

            return false;
        }
        if (preg_match('/^[a-f0-9]{64}$/Di', $legacySignature) !== 1) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $secret), strtolower($legacySignature));
    }

    /** @param array<string, mixed> $resource */
    public function captureFromWebhook(array $resource): GatewayCapture
    {
        if (($resource['status'] ?? null) !== 'COMPLETED') {
            throw new RuntimeException('The SellApp charge is not completed.');
        }
        $method = is_string($resource['payment_method'] ?? null)
            ? strtoupper($resource['payment_method'])
            : '';
        if (!in_array($method, $this->paymentMethods(), true)) {
            throw new RuntimeException('SellApp completed the charge with an unapproved payment method.');
        }
        $chargeId = $this->chargeId($resource['id'] ?? null);
        $reference = $resource['reference'] ?? null;
        $this->assertReference($reference);
        $currency = is_string($resource['currency'] ?? null)
            ? strtoupper($resource['currency'])
            : '';
        if (preg_match('/^[A-Z]{3}$/D', $currency) !== 1) {
            throw new RuntimeException('SellApp returned an invalid currency.');
        }
        $email = is_string($resource['email'] ?? null) ? trim($resource['email']) : '';
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('SellApp returned an invalid payer email.');
        }
        $transaction = $resource['gateway_data']['transaction_id'] ?? null;
        if (!is_string($transaction) || preg_match('/^[A-Za-z0-9._-]{1,191}$/D', $transaction) !== 1) {
            $transaction = 'sellapp-charge-' . $chargeId;
        }

        return new GatewayCapture(
            $chargeId,
            $transaction,
            $this->minorUnits($resource['total'] ?? null),
            $currency,
            $reference,
            $email === '' ? null : mb_substr($email, 0, 254),
        );
    }

    /** @param array<string, mixed> $options
     *  @return array<string, mixed>
     */
    private function request(string $method, string $path, array $options = []): array
    {
        if (!$this->isEnabled()) {
            throw new RuntimeException('SellApp is not configured.');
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
            'Authorization' => 'Bearer ' . $this->credential('api_key'),
            'X-STORE' => $this->store(),
        ], is_array($options['headers'] ?? null) ? $options['headers'] : []);
        try {
            $response = $this->http->request($method, self::BASE_URL . $path, $options);
        } catch (Throwable $exception) {
            throw new RuntimeException('SellApp is currently unavailable.', 0, $exception);
        }
        if (strtolower(trim(explode(';', $response->getHeaderLine('Content-Type'), 2)[0])) !== 'application/json') {
            throw new RuntimeException('SellApp returned an invalid response type.');
        }
        $body = (string) $response->getBody();
        if (strlen($body) > self::MAX_RESPONSE_BYTES) {
            throw new RuntimeException('SellApp returned an oversized response.');
        }
        try {
            $payload = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new RuntimeException('SellApp returned an invalid response.', 0, $exception);
        }
        if (!is_array($payload) || $response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw new RuntimeException('SellApp rejected the charge request.');
        }

        return $payload;
    }

    /** @return list<string> */
    private function paymentMethods(): array
    {
        $methods = $this->configuration['crypto_methods'] ?? null;
        if (!is_array($methods) || !array_is_list($methods)) {
            return [];
        }
        $valid = [];
        foreach ($methods as $method) {
            if (is_string($method) && in_array(strtoupper($method), self::CRYPTO_METHODS, true)) {
                $valid[strtoupper($method)] = strtoupper($method);
            }
        }

        return array_values($valid);
    }

    private function store(): string
    {
        $store = $this->configuration['store'] ?? '';

        return is_string($store) ? strtolower(trim($store)) : '';
    }

    private function credential(string $key): string
    {
        $value = $this->configuration[$key] ?? null;

        return is_string($value) && strlen($value) <= 4096 ? trim($value) : '';
    }

    private function chargeId(mixed $value): string
    {
        if (
            (is_int($value) && $value > 0)
            || (is_string($value) && preg_match('/^[1-9][0-9]{0,18}$/D', $value) === 1)
        ) {
            return (string) $value;
        }

        throw new RuntimeException('SellApp charge identifier is invalid.');
    }

    private function assertReference(mixed $reference): void
    {
        if (!is_string($reference) || preg_match('/^[a-f0-9]{64}$/D', $reference) !== 1) {
            throw new RuntimeException('SellApp donation reference is invalid.');
        }
    }

    private function minorUnits(mixed $amount): int
    {
        if (is_int($amount)) {
            $amount = (string) $amount;
        } elseif (is_float($amount) && is_finite($amount)) {
            $amount = number_format($amount, 2, '.', '');
        }
        if (
            !is_string($amount)
            || preg_match('/^(0|[1-9][0-9]*)(?:\.([0-9]{1,2}))?$/D', $amount, $matches) !== 1
        ) {
            throw new RuntimeException('SellApp returned an invalid amount.');
        }
        $minor = ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '', 2, '0');
        if ($minor <= 0) {
            throw new RuntimeException('SellApp returned an invalid amount.');
        }

        return $minor;
    }

    private function callbackUrl(string $url, bool $allowLocal = true): string
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new RuntimeException('SellApp callback URL is invalid.');
        }
        $parts = parse_url($url);
        if (
            !is_array($parts)
            || array_key_exists('user', $parts)
            || array_key_exists('pass', $parts)
            || array_key_exists('fragment', $parts)
        ) {
            throw new RuntimeException('SellApp callback URL is invalid.');
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        $local = $allowLocal
            && $scheme === 'http'
            && in_array($host, ['localhost', '127.0.0.1', '::1'], true);
        if ($scheme !== 'https' && !$local) {
            throw new RuntimeException('SellApp callback URLs must use HTTPS.');
        }

        return $url;
    }

    private function isCheckoutUrl(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));

        return is_array($parts)
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && ($host === 'sell.app' || str_ends_with($host, '.sell.app'))
            && !array_key_exists('user', $parts)
            && !array_key_exists('pass', $parts)
            && !array_key_exists('port', $parts);
    }
}
