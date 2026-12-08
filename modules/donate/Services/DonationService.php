<?php

namespace Modules\Donate\Services;

use FusionGen\Authentication\RecoveryAccountRepository;
use Modules\Donate\Domain\DonationCheckout;
use Modules\Donate\Domain\GatewayCapture;
use Modules\Donate\Gateways\CustomerPaymentGateway;
use Modules\Donate\Gateways\GatewayRegistry;
use Modules\Donate\Gateways\WebhookCompletionGateway;
use Modules\Donate\Infrastructure\DonationPackageRepository;
use Modules\Donate\Infrastructure\DonationRepository;
use RuntimeException;
use Throwable;

/** Coordinates local state and external gateways without trusting browser payment data. */
final class DonationService
{
    public function __construct(
        private readonly DonationRepository $donations,
        private readonly DonationPackageRepository $packages,
        private readonly GatewayRegistry $gateways,
        private readonly RecoveryAccountRepository $accounts,
    ) {
    }

    public function start(
        int $accountId,
        int $packageId,
        string $gatewaySlug,
        string $returnUrl,
        string $cancelUrl,
        string $username,
        string $locale,
    ): DonationCheckout {
        $gateway = $this->gateways->enabled($gatewaySlug);
        $package = $this->packages->find($packageId);
        if ($package === null) {
            throw new RuntimeException('Donation package does not exist.');
        }
        $reference = bin2hex(random_bytes(32));
        $id = $this->donations->createPending(
            $reference,
            $gateway->slug(),
            $package,
            $accountId,
            $gateway->currency(),
        );

        try {
            $description = (string) lang('Donate.checkoutDescription', [$package->points]);
            $returnUrl .= '?reference=' . rawurlencode($reference);
            $cancelUrl .= '?reference=' . rawurlencode($reference);
            if ($gateway instanceof CustomerPaymentGateway) {
                $account = $this->accounts->findByUsername($username);
                if ($account === null || $account->id !== $accountId) {
                    throw new RuntimeException('The donation account email is unavailable.');
                }
                $checkout = $gateway->createCustomerCheckout(
                    $reference,
                    $package,
                    $description,
                    $returnUrl,
                    $cancelUrl,
                    $account->email,
                    $locale,
                );
            } else {
                $checkout = $gateway->createCheckout(
                    $reference,
                    $package,
                    $description,
                    $returnUrl,
                    $cancelUrl,
                );
            }
            $this->donations->attachOrder($id, $checkout->orderId);
        } catch (Throwable $exception) {
            $this->donations->fail($id, 'gateway_create_failed');
            throw $exception;
        }

        return new DonationCheckout($reference, $checkout->approvalUrl);
    }

    public function completeForAccount(
        int $accountId,
        string $gatewaySlug,
        string $reference,
        string $returnedOrderId = '',
    ): bool {
        $donation = $this->donations->forAccount($reference, $accountId);
        if (
            $donation === null
            || !hash_equals((string) $donation['gateway'], $gatewaySlug)
        ) {
            throw new RuntimeException('Donation does not exist.');
        }
        if ((string) $donation['status'] === 'confirmed') {
            return true;
        }
        $orderId = $donation['gateway_order_id'] ?? null;
        if (!is_string($orderId) || $orderId === '') {
            throw new RuntimeException('Gateway order does not match the donation.');
        }
        if ($returnedOrderId !== '' && !hash_equals($orderId, $returnedOrderId)) {
            throw new RuntimeException('Gateway order does not match the donation.');
        }

        $gateway = $this->gateways->enabled($gatewaySlug);
        if ($gateway instanceof WebhookCompletionGateway) {
            return false;
        }
        $capture = $gateway->capture($orderId, substr($reference, 0, 30) . '-capture');

        return $this->donations->confirmCapture($gatewaySlug, $capture);
    }

    public function completeWebhook(string $gatewaySlug, GatewayCapture $capture): bool
    {
        return $this->donations->confirmCapture($gatewaySlug, $capture, 'webhook');
    }

    public function cancelForAccount(
        int $accountId,
        string $gatewaySlug,
        string $reference,
        string $returnedOrderId = '',
    ): bool {
        $donation = $this->donations->forAccount($reference, $accountId);
        if (
            $donation === null
            || !hash_equals((string) $donation['gateway'], $gatewaySlug)
            || !is_string($donation['gateway_order_id'] ?? null)
            || $donation['gateway_order_id'] === ''
        ) {
            return false;
        }
        $orderId = $donation['gateway_order_id'];
        if ($returnedOrderId !== '' && !hash_equals($orderId, $returnedOrderId)) {
            return false;
        }

        return $this->donations->cancel($gatewaySlug, $reference, $accountId, $orderId);
    }
}
