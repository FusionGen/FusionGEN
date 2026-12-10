# Security and performance

Security checks are server-side contracts, not optional UI behavior.

## Required security review

Every module must consider:

- authentication and exact permission checks;
- ACP PIN protection for administration controllers;
- CI4 CSRF protection for state changes;
- CI4 validation, type normalization, length limits, and allow-lists;
- bound SQL and emulator-specific identifiers;
- escaped output and sanitized rich HTML;
- versioned caching of sanitized rich HTML through the optional FusionGEN data
  cache, without weakening the sanitizer when caching is disabled or fails;
- native lazy loading and asynchronous decoding for deferred module, sidebox and
  administrator-authored images; interface-critical avatars, CAPTCHAs and QR
  codes remain eager so controls never appear late;
- safe redirects and same-origin AJAX URLs;
- SSRF protection for operator or user-supplied URLs;
- LFI/RFI and path traversal for files, templates, and assets;
- archive bombs, symbolic links, executable uploads, and MIME confusion;
- webhook signature and payment amount verification;
- replay protection and idempotency;
- transaction isolation or locks for points, votes, stock, and rewards;
- rate limits for login, PIN, CAPTCHA, TOTP, recovery, and expensive searches;
- secret redaction in errors, audit events, and logs.

Do not trust a hidden field, disabled button, referer header, filename extension,
JavaScript result, callback query value, or provider-supplied display status.

## CAPTCHA providers

FusionCaptcha is the default provider. It performs a local SHA-256 proof of work
in a same-origin Web Worker and requires no external account or key. Its
challenge and verification endpoints are POST-only and protected by CI4 CSRF
validation. Challenges and final tokens are short-lived, one-time, bound to the
requested form action, browser session, normalized client address, and user
agent, and rate-limited by both session and address. Several open forms receive
independent challenge IDs, so concurrent tabs do not overwrite each other.

The built-in image CAPTCHA remains available as an accessibility and
compatibility alternative. Google reCAPTCHA v2/v3 and Cloudflare Turnstile are
optional remote providers. Their secret keys stay in `app/Config/fusion.php`
and are never rendered into the ACP or browser. Adjust FusionCaptcha difficulty
carefully: higher values increase both bot cost and legitimate client CPU time.

## Performance rules

- Cache structured data rather than rendered HTML so themes and languages remain
  correct.
- Include realm, emulator, locale, account scope, and other data boundaries in a
  cache key where relevant.
- Cache only after authorization decisions when data is private.
- Put explicit upper bounds on pagination, query limits, file counts, payload
  size, decompressed size, retries, and remote timeouts.
- Avoid remote database, SOAP, RA, HTTP, and update checks in the critical path
  when the page can render without them.
- Use AJAX for optional dashboard and realm widgets, but render accessible error
  and loading states.
- Prevent duplicate concurrent jobs with an atomic lock.
- Avoid N+1 queries and repeated manifest, ACL, route, and emulator discovery.
- Measure before adding a cache and add an invalidation rule with it.

## Structured data cache

FusionGEN's replacement for the CI3 cache library is the shared
`fusionDataCache` service. It uses CI4's configured cache handler (the file
handler under `writable/cache/` by default), but isolates CMS data from
sessions, throttles, background jobs, CAPTCHA state and other operational
entries.

```php
$cache = service('fusionDataCache');
$value = $cache->get('example_public_rows_v1');

if (!is_array($value)) {
    $value = $repository->loadPublicRows();
    $cache->save('example_public_rows_v1', $value, 300);
}
```

Cache arrays and domain data instead of rendered Smarty pages. The sole HTML
exception is operator-authored rich text after it has passed the central HTML
Purifier policy; those immutable fragments are keyed by the policy version,
purifier version, and complete source-content hash. Use a fixed prefix and a
schema version in every other key. Add the realm cache identity, locale, page,
or other boundary whenever the result varies by it. Hash user-controlled key
parts before passing them to CI4 because cache handlers reserve characters and
have different key-length limits.

Every create, update, or delete operation must invalidate the corresponding
key after the database operation succeeds. Restricted pages, account data,
balances, ACL grants or decisions, sessions, security tokens, payment
transactions and other private or mutable security state must not enter a
shared persistent data cache. A short request-local memo is acceptable when it
cannot cross users or requests.

The current shared caches cover public page records, changelog rows, teleport
locations, donation packages, menu and slider definitions, sidebox placements
and content, realm descriptors, item metadata, public rankings, online state,
and aggregate visitor graphs. Realm and character keys include their realm or
emulator identity where the data can differ between cores.

## AJAX contract

JSON endpoints return predictable keys and meaningful HTTP status codes. The
client handles timeout, cancellation, invalid JSON, authentication expiry, CSRF
rotation, and offline realms. Multiple widgets should load independently so one
failure does not delay the page or erase successful results.

See [ACP/UCP AJAX error handling](ajax-error-handling.md) for audited handlers,
visible fallback requirements, retry constraints and regression coverage.

## Sensitive actions and TOTP

Actions that change credentials or other security-sensitive account data must
verify a fresh TOTP code when the account has TOTP enabled. Add the shared route
filter to a POST, PUT, PATCH, or DELETE route and provide the safe form page as
its argument:

```php
$routes->post('example/security/change', 'Modules\\Example\\Controllers\\SecurityController::change', [
    'filter' => ['auth', 'permission:example.manage', 'totpstepup:example/security'],
]);
```

HTML forms submit the code as `totp_code`. AJAX and JSON clients use the same
field or the `X-FusionGEN-TOTP` header. A failed AJAX check returns status 422,
`status: totp_required`, translated field errors, and the rotated CSRF hash.
The filter allows the request unchanged when the selected emulator does not
support TOTP or the account has not enabled it.
