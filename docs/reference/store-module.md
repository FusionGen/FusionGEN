# Native Store module

The CI3 Store module has been replaced by `modules/store`. It keeps the existing
`store_items` and `store_groups` catalogue data, the `view`, `moderate`, and
`manage` permissions, and all effective ACL assignments. The migration
normalizes the old camel-case permission names into direct group grants.

The public catalogue and checkout remain AJAX-driven and use Smarty views. Every
cart line, price, realm, character owner, offline requirement, and balance is
validated again on the server. VP/DP charging and order creation run under a row
lock. `store_orders` replaces the lossy `order_log`; delivery failures remain in
the ledger and an authorized administrator can refund each definitely failed
order exactly once. Partially delivered orders are deliberately excluded from
automatic refunds and require manual review. A completed ingame delivery is
reported as successful even if only the final ledger-state update fails, which
prevents a browser retry from duplicating the delivered items.

Item delivery is ingame mail, not SMTP. `RealmConsoleClient` reads console
credentials from the selected `realms` record. Each concrete emulator definition
declares its own SOAP URI and delivery command: AzerothCore uses `urn:AC`, MaNGOS
uses `urn:MaNGOS`, Trinity uses `urn:TC`, and the MoP/SkyFire definition uses
`urn:SF`. Item stacks and the attachment limit are handled before SOAP commands
are sent.

Operator settings remain in `modules/store/Config/Store.php`; the safe
admin-editing allowlist is `modules/store/Config/Configuration.php`. No module
configuration is stored in the manifest. Console-command and restricted mutation-query
products are retained but disabled by default. When explicitly enabled, queries
accept only one bound `UPDATE`, `INSERT`, `DELETE`, or `REPLACE` statement and
commands pass the realm-console safety policy.

The Store uses the shared realm console service. Console transport, URN and health-check command belong to each concrete emulator definition; operator credentials are decrypted only immediately before a bounded connection attempt or delivery. Admin realm management exposes a CSRF-protected, permission-filtered, rate-limited console test and never renders stored passwords.
