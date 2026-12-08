<?php

namespace Modules\Donate\Gateways;

use RuntimeException;

final class GatewayRegistry
{
    /** @var array<string, PaymentGateway> */
    private array $gateways = [];

    /** @param list<PaymentGateway> $gateways */
    public function __construct(array $gateways)
    {
        foreach ($gateways as $gateway) {
            $slug = $gateway->slug();
            if (preg_match('/^[a-z][a-z0-9_-]{0,31}$/', $slug) !== 1) {
                throw new RuntimeException('Payment gateway slug is invalid.');
            }
            if (isset($this->gateways[$slug])) {
                throw new RuntimeException(sprintf('Payment gateway "%s" is registered more than once.', $slug));
            }

            $this->gateways[$slug] = $gateway;
        }
    }

    public function enabled(string $slug): PaymentGateway
    {
        $gateway = $this->gateways[$slug] ?? null;
        if ($gateway === null || !$this->isAvailable($gateway)) {
            throw new RuntimeException('The requested payment gateway is unavailable.');
        }

        return $gateway;
    }

    /** @return list<string> */
    public function enabledSlugs(): array
    {
        return array_keys(array_filter(
            $this->gateways,
            fn (PaymentGateway $gateway): bool => $this->isAvailable($gateway),
        ));
    }

    /**
     * @return list<array{slug: string, name: string, currency: string, currencySign: string}>
     */
    public function enabledOptions(): array
    {
        $options = [];
        foreach ($this->gateways as $gateway) {
            if (!$this->isAvailable($gateway)) {
                continue;
            }

            $presentation = $gateway instanceof PaymentGatewayPresentation
                ? $gateway
                : null;
            $options[] = [
                'slug' => $gateway->slug(),
                'name' => $presentation?->displayName() ?? $this->defaultName($gateway->slug()),
                'currency' => $gateway->currency(),
                'currencySign' => $presentation?->currencySign() ?? '',
            ];
        }

        return $options;
    }

    private function defaultName(string $slug): string
    {
        return ucwords(str_replace(['-', '_'], ' ', $slug));
    }

    private function isAvailable(PaymentGateway $gateway): bool
    {
        try {
            return $gateway->isEnabled();
        } catch (\Throwable) {
            log_message('warning', 'Payment gateway "{gateway}" availability check failed.', [
                'gateway' => $gateway->slug(),
            ]);

            return false;
        }
    }
}
