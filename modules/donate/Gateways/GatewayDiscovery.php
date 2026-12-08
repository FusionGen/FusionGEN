<?php

namespace Modules\Donate\Gateways;

use FusionGen\Modules\ModuleRuntimeRegistry;
use FusionGen\Modules\ModuleServiceRegistry;
use Throwable;

/**
 * Discovers enabled donate_* modules through one small convention:
 * Config\Services::paymentGateway() must return a PaymentGateway.
 */
final class GatewayDiscovery
{
    public function __construct(
        private readonly ModuleRuntimeRegistry $runtime,
        private readonly ModuleServiceRegistry $services,
    ) {
    }

    /** @return list<PaymentGateway> */
    public function discover(): array
    {
        $gateways = [];

        foreach ($this->runtime->enabled() as $module) {
            $moduleSlug = $module['slug'];
            if (!str_starts_with($moduleSlug, 'donate_')) {
                continue;
            }

            $gatewaySlug = substr($moduleSlug, strlen('donate_'));
            if (preg_match('/^[a-z][a-z0-9_-]{0,31}$/', $gatewaySlug) !== 1) {
                $this->reportInvalid($moduleSlug, 'its gateway slug is invalid');

                continue;
            }

            try {
                $gateway = $this->services->get($moduleSlug, 'paymentGateway');
            } catch (Throwable) {
                $this->reportInvalid($moduleSlug, 'paymentGateway() could not be resolved');

                continue;
            }
            if (!$gateway instanceof PaymentGateway) {
                $this->reportInvalid($moduleSlug, 'paymentGateway() did not return PaymentGateway');

                continue;
            }
            if (!hash_equals($gatewaySlug, $gateway->slug())) {
                $this->reportInvalid($moduleSlug, 'the service slug does not match the module name');

                continue;
            }

            $gateways[] = $gateway;
        }

        return $gateways;
    }

    private function reportInvalid(string $module, string $reason): void
    {
        log_message('warning', 'Donate gateway module "{module}" was skipped: {reason}', [
            'module' => $module,
            'reason' => $reason,
        ]);
    }
}
