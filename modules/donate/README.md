# Donate gateway configuration

The Donate module keeps operator credentials in PHP configuration files. Never add live credentials to a module manifest or commit them to Git.

## Stripe

1. Copy the distributed defaults from `Config/Stripe.php.dist` to `Config/Stripe.php` when the live file does not exist.
2. Set `secret_key`, `webhook_secret`, currency and currency sign.
3. Register `https://your-domain.example/donate/stripe/webhook` in Stripe Workbench.
4. Subscribe to `checkout.session.completed` and `checkout.session.async_payment_succeeded`.
5. Enable the gateway only after the webhook signing secret has been saved.

Stripe Checkout uses the provider-hosted payment page. FusionGEN verifies the raw webhook signature and retrieves the Checkout Session from Stripe before crediting points.

## SellApp Crypto

1. Copy the distributed defaults from `Config/SellApp.php.dist` to `Config/SellApp.php` when the live file does not exist.
2. Create a scoped SellApp API key with charge access and set `api_key` and the store slug.
3. Create a webhook signing secret in the SellApp storefront developer settings and save it as `webhook_secret`.
4. Register `https://your-domain.example/donate/sellapp/webhook` for `charge.completed` events.
5. Keep only the wanted documented crypto providers in `crypto_methods`, then enable the gateway.

SellApp browser returns never credit points. Only a valid signed `charge.completed` event with the expected reference, amount, currency and crypto method can complete the donation.

## Database

Run `php spark migrate` after installing this version. The migration adds the durable webhook inbox used for replay protection and audit recovery.
