<?php

declare(strict_types=1);

namespace Modules\Donate\Config;

use FusionGen\Localization\ManifestTextResolver;
use FusionGen\Modules\ModuleConfigurationChoiceProvider;

/** Discovers gateway module choices without constructing payment clients. */
final class DefaultGatewayChoices implements ModuleConfigurationChoiceProvider
{
    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [
            'paypal' => 'PayPal',
            'stripe' => 'Stripe',
            'sellapp' => 'SellApp Crypto',
        ];
        $locale = service('request')->getLocale();

        foreach (service('moduleRuntimeRegistry')->enabled() as $module) {
            $moduleSlug = $module['slug'];
            if (!str_starts_with($moduleSlug, 'donate_')) {
                continue;
            }

            $gatewaySlug = substr($moduleSlug, strlen('donate_'));
            if (preg_match('/^[a-z][a-z0-9_-]{0,31}$/D', $gatewaySlug) !== 1) {
                continue;
            }
            $options[$gatewaySlug] = ManifestTextResolver::resolve(
                $module['manifest']['name'] ?? null,
                ucwords(str_replace(['-', '_'], ' ', $gatewaySlug)),
                $module['path'],
                $locale,
            );
        }

        return $options;
    }
}
