# ACP and UCP AJAX error handling

User-triggered requests must display a localized error in the page or an alert,
reset their loading state, and preserve input when the outcome is uncertain.
HTTP 2xx alone is not proof of success: validate the expected response shape.
Never inject a PHP exception/proxy document into a table or interpret empty JSON
as a successful mutation.

## Audited handlers

| Area | Failure feedback and coverage |
| --- | --- |
| Shared ACP forms | Alert, loading reset, explicit JSON success marker; regression-tested |
| ACP account table | Localized alert for HTTP/format/network errors; cancelled searches cannot replace newer results; regression-tested |
| ACP updates/preflight | Visible error; failed preflight keeps installation disabled; regression-tested |
| ACP store, GM, polls, spotlight | Existing alerts/loading reset reviewed and regression-tested; polls now use a nonempty fallback |
| ACP vote autofill | Localized status on failure; manual fields remain usable; regression-tested |
| UCP profile/password/deletion | Field errors or global fallback for other failures; regression-tested |
| UCP 2FA/avatar | Visible fallback for unknown JSON errors and loading reset; regression-tested |
| Message recipient suggestions | Error distinct from empty results; manual input remains possible; regression-tested |
| Unstuck/levelup/teleport | Existing visible status/loading reset reviewed and regression-tested using mocked requests |
| Store checkout/donate/vote | Existing error/status handlers reviewed; no purchases, payments or votes performed |
| Authentication/captcha/CSRF | Existing client contracts retained |
| Default frontend/ACP mail dispatch | Nonmodal warning on request failure; never automatically replayed; regression-tested |

Only intentionally cancelled/superseded search requests may suppress an error.
Network failures, interrupted bodies, invalid JSON, expired sessions, HTTP 403
and HTTP 500 must not silently clear the status. Unknown field names must not
make an otherwise valid error disappear.

## Retry safety

Never automatically retry uncertain POST requests. The shared public form
client retains its existing **single, bounded** CSRF retry only for the explicit
`csrf_expired` rejection from the pre-controller filter. It guarantees that the
controller did not execute. Other failures do not authorize a retry.

Client error handling cannot recover every PHP crash. CI4/server logs remain
necessary for bootstrap errors, process termination and server failures before
a valid response exists.

## Tests

Run `php tools/run_contracts.php`. Relevant client contracts include
`account_ajax_failure_contract.js`, `admin_form_submit_contract.js`,
`admin_access_client_contract.js`, `ucp_csrf_client_contract.js` and
`installer_ajax_client_contract.js`.

The failure fixtures run the distributed scripts with isolated DOM/request
adapters: HTTP 500/403, malformed/unexpected JSON, network/body aborts, visible
feedback, loading reset, no replay and selected success paths. They do not
change credentials, delete accounts, modify game characters or make financial
transactions. Supplement these with local-browser checks against disposable
endpoints, never production mutations.
