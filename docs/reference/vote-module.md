# Native Vote module

`modules/vote` replaces the complete CI3 Vote package. Existing `vote_sites`,
`vote_log`, `monthly_votes`, `account_data.vp`, and `account_data.total_votes`
remain the canonical data. The migration preserves assignments while renaming
the old camel-case permissions and adds indexes for the cooldown checks.

Public vote submission remains AJAX-driven. A named database lock and an
account row lock serialize cooldown checking, vote logging, point crediting,
and monthly statistics in one transaction. Account and optional IP locks are
both enforced under concurrency. Expired log cleanup is cache-throttled.

Callback providers are an explicit allowlist in `Config/Callbacks.php`.
Callbacks accept only the provider-specific HTTP method, parameter source and
account parameter, verify the request IP against the configured provider
hostname, select exactly one matching callback-enabled topsite, and use only
server-side points and intervals. DNS source resolution supports public IPv4
and IPv6 addresses and is cached for five minutes. The narrow callback route is
excluded from browser CSRF; all user and administrator mutations retain global
CSRF and CI4 validation.

Every provider receives a separate callback token derived from the random
installer key and its provider slug. The token is part of the ACP-only callback
URL and is checked with `hash_equals()` before a vote is processed. The token is
never stored in a manifest or database. Callback retries inside the configured
vote interval return success without awarding points a second time.

The supported voting providers use the following callback contracts:
XtremeTop100 uses the `postback`
vote parameter and returns `custom`; TopG returns `p_resp`; TopServer.Live sends
a `POST` from `callback.topserver.live` with `reward` in the query string; and
Top100Arena sends `postback` in the POST body. The unreachable, undocumented
`topstatus.net` definition is not treated as a verified provider. Bundled logos
for other topsites do not imply callback support; a provider is added only when
its callback contract can be verified.

Operator settings remain in `Config/Settings.php`; the optional admin-editor
allowlist remains in `Config/Configuration.php`. Neither appears in
`manifest.json`.
