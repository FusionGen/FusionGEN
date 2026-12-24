<?php

// Isolated transport: no gateway credentials, network calls or account writes.
namespace CodeIgniter\Cache {
    interface CacheInterface {}
    final class TokenFixture implements CacheInterface
    {
        public function get(string $key): string { return 'fixture'; }
    }
}

namespace CodeIgniter\HTTP {
    final class CURLRequest
    {
        public array $responses = [];

        public function request($method, $url, $options): object
        {
            [$verb, $path, $status, $data] = array_shift($this->responses) ?? [null, null, null, null];
            if ($method !== $verb || $url !== 'https://api-m.sandbox.paypal.com' . $path) {
                throw new \LogicException('Unexpected provider request');
            }
            return new class ($status, $data) {
                public function __construct(private int $status, private array $data) {}
                public function getHeaderLine($name): string { return 'application/json'; }
                public function getStatusCode(): int { return $this->status; }
                public function getBody(): string { return json_encode($this->data, JSON_THROW_ON_ERROR); }
            };
        }
    }
}

namespace {
    use Modules\Donate\Infrastructure\PayPalApiClient;

    $module = dirname(__DIR__) . '/modules/donate/';
    require $module . 'Domain/GatewayCapture.php';
    require $module . 'Infrastructure/PayPalHttpException.php';
    require $module . 'Infrastructure/PayPalApiClient.php';
    $http = new CodeIgniter\HTTP\CURLRequest();
    $client = new PayPalApiClient($http, new CodeIgniter\Cache\TokenFixture(), [
        'enabled' => true, 'mode' => 'sandbox', 'client_id' => 'fixture', 'client_secret' => 'fixture',
        'webhook_id' => 'TESTHOOK',
    ]);
    $ref = str_repeat('a', 64);
    $path = '/v2/checkout/orders/ORDER123';
    $event = [
        'id' => 'CAPTURE123', 'status' => 'COMPLETED',
        'amount' => ['currency_code' => 'USD', 'value' => '20.00'],
        'supplementary_data' => ['related_ids' => ['order_id' => 'ORDER123']],
    ];
    $order = [
        'id' => 'ORDER123', 'status' => 'COMPLETED',
        'payment_source' => ['paypal' => ['email_address' => 'test@example.org']],
        'purchase_units' => [['reference_id' => $ref, 'payments' => ['captures' => [$event + ['custom_id' => $ref]]]]],
    ];
    $get = ['GET', $path, 200, $order];
    foreach ([201, 422] as $status) {
        $http->responses = [['POST', $path . '/capture', $status, ['id' => 'ORDER123', 'status' => 'COMPLETED']], $get];
        $result = $client->captureOrder('ORDER123', 'stable-request');
        if ($result->reference !== $ref || $result->payerEmail !== 'test@example.org'
            || $result->transactionId !== 'CAPTURE123' || $result->amountMinor !== 2000 || $http->responses) {
            throw new RuntimeException('Unexpected capture metadata');
        }
    }
    $http->responses = [$get];
    if ($client->captureFromWebhook($event) != $result || $http->responses) {
        throw new RuntimeException('Webhook must use the same order without another capture');
    }
    foreach ([['id' => 'OTHER'], ['amount' => ['currency_code' => 'USD', 'value' => '1.00']],
        ['custom_id' => str_repeat('b', 64)]] as $change) {
        $http->responses = [$get];
        try {
            $client->captureFromWebhook($change + $event);
            throw new LogicException('Conflicting event accepted');
        } catch (RuntimeException $e) {
            if (!str_contains($e->getMessage(), 'does not match')) {
                throw $e;
            }
        }
    }
    $headers = ['transmission_id' => 'TEST123', 'transmission_time' => '2026-01-01T10:00:00Z',
        'auth_algo' => 'SHA256withRSA', 'cert_url' => 'https://api.paypal.com/v1/notifications/certs/TEST',
        'transmission_sig' => str_repeat('A', 128)];
    foreach (['FAILURE', 'SUCCESS'] as $status) {
        $http->responses = [['POST', '/v1/notifications/verify-webhook-signature', 200, ['verification_status' => $status]]];
        if ($client->verifyWebhook($headers, ['resource' => $event]) !== ($status === 'SUCCESS') || $http->responses) {
            throw new LogicException('Unexpected signature decision');
        }
    }
    echo "PayPal order contract passed.\n";
}
