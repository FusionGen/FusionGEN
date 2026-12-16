# Native Donate module

`modules/donate` is the only Donate runtime. The former CI3 module has been removed.

## Configuration

- `Config/Donation.php` selects the default gateway (`paypal`) and the admin page size.
- `Config/PayPal.php` contains the operator-owned PayPal mode, REST client credentials, webhook ID, currency and currency sign.
- Live credentials must be entered only in `Config/PayPal.php`; they do not belong in `.env.example`, the manifest, the database or logs.
- PayPal stays disabled until `enabled` is `true` and both REST credentials are present.
- The webhook URL is `/donate/paypal/webhook`. Configure it for `PAYMENT.CAPTURE.COMPLETED` events and copy the resulting webhook ID into `Config/PayPal.php`.

## Data model

`paypal_donate` remains the operator-managed package-value table (`price` and awarded `points`). Its established name is retained, but the values are available to every enabled gateway. All gateways write payment state to the shared `donations` ledger. Gateway credentials never enter that table.

Migration `2026-08-11-000005` keeps only the newest legacy row for each PayPal order, imports those rows into `donations`, preserves existing Donate ACL assignments, and then drops `paypal_logs`. Fresh installs create `donations` directly.

## Confirmation guarantees

The browser supplies only a package ID. Price, currency and points come from server-side configuration and `paypal_donate`. The return handler captures the order through PayPal Orders v2 and verifies order ID, reference, amount, currency and capture status. The webhook independently verifies its signature through PayPal before processing a completed capture.

Point crediting, the monthly income update and transaction confirmation run inside one database transaction with a row lock. Repeated returns, webhook retries and concurrent callbacks therefore cannot credit a transaction twice.

## Additional gateways

An installed and enabled module named `donate_<gateway>` is discovered automatically. It needs no change in FusionGEN or the Donate module. Its conventional `Config/Services.php` exposes one method:

```php
public static function paymentGateway(bool $getShared = true): PaymentGateway
{
    return new ExampleGateway(/* module-local configuration and dependencies */);
}
```

The returned gateway slug must equal the suffix of the module directory. For example, `modules/donate_stripe` uses the namespace `Modules\DonateStripe` and returns the slug `stripe`. Credentials and operator settings stay in that gateway module's `Config/` files. `Config/Routes.php` is needed only when the provider requires callbacks or webhooks.

Every gateway implements `PaymentGateway`. It may additionally implement `PaymentGatewayPresentation` for its brand name and currency sign; a translated `displayName()` should use the module's language files. The browser return contract uses the supplied return URL, keeps its `reference` query parameter, and returns the provider order ID as `token`. FusionGEN validates the enabled gateway, account, reference, stored order ID, amount and currency before crediting points.
