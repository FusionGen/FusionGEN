# Database and realm integration

## Current topology

The CMS bootstrap schema is in `install/SQL/database.sql`; the installer writes
the ignored `app/Config/connections.php` file. Native CI4 sessions use filesystem
storage below `writable/session`, so the CMS schema contains no session table.
The authoritative table ownership map is
`app/FusionGen/Installation/CmsSchemaDefinition.php`.

The native realm registry reads the CMS `realms` table and creates separate CI4 database connections for each realm's world and characters databases. Each selected emulator resolves to its own native definition under `app/FusionGen/Emulators/Definitions/`; those definitions own the authentication/hash, tables, columns and Core-specific queries.

## Native connection and configuration boundaries

* The installer atomically writes the ignored, non-public
  `app/Config/connections.php` and configures the CMS (`default`) and shared
  authentication (`account`) databases there. Do not put database credentials
  in `.env.example`. Realm/world/character connections and the selected
  emulator remain CMS data in the `realms` table.
* The installer writes general CMS metadata to ignored `app/Config/fusion.php`
  and the verified initial CMS owner identity to ignored
  `app/Config/owner-config.php`; neither file contains realm credentials. The initial
  owner permissions are persisted from valid native module manifests during
  the final locked installation step.
* `RealmRegistry` reads realm descriptors. `RealmCharacterDatabase` and `RealmWorldDatabase` provide the corresponding game database access using explicit emulator definitions. There is no `get_instance()` fallback.
* Realm database and console usernames and passwords are encrypted at rest with CI4 Encryption (OpenSSL AES-256-CTR plus SHA-512 authentication). The random 256-bit key lives only in ignored `app/Config/connections.php`; ciphertext is bound to its realm ID and column, and plaintext runtime fallback is rejected. The credential migrations are irreversible by rollback and must be preceded by a database and key backup. Never log DSNs, usernames, passwords or console credentials.

Migration `2026-12-09-000001` expands all four realm username columns to `TEXT`
and encrypts existing nonempty values with the existing installation key. It
validates already-encrypted values without encrypting them again. Installers,
realm administration, game-database connections, console transport, and backup
workers use the same field-bound cipher. Only the authorized realm edit form
receives decrypted usernames; public realm descriptors and backup listings do
not include them. Backups decrypt credentials only when resolving a target.

The entire CMS/Auth configuration, including its realm encryption material, is
stored as an authenticated AES-256-GCM envelope in non-public, Git-ignored
`app/Config/connections.php`. Its separate random 256-bit bootstrap key lives in
`app/Config/connections.key.php`; both files must be backed up securely and are
protected from update replacement. No DB or CI4 encryption service is needed to
open the envelope, so database startup has no circular dependency.

New installer writes are encrypted immediately. Migration
`2026-12-09-000002` converts an existing plaintext config without changing its
realm key or connection settings. Operators without CLI access can also use
**ACP → Settings → Private database configuration** to perform this conversion.
It is a CSRF/permission/PIN-protected POST and requires TOTP when enabled.
Runtime reads of legacy plaintext files remain available until conversion;
missing/wrong keys or tampered encrypted files fail closed and are never
silently replaced with a new key. Losing the bootstrap key makes the encrypted
configuration unrecoverable. Full access to both private files defeats this
at-rest protection; it is not protection against a compromised PHP process.
* Use CI4 connections, Query Builder, and repositories. Preserve raw SQL only when documented as emulator-specific and bind every value.
* Migrate the CMS schema using CI4 migrations. Do not attempt to run game-server schemas through CMS migrations; their ownership remains with the selected emulator/server distribution.

## Data migration principles

Existing CMS data is production state and must be preserved. Initial CI4 migrations introduce module lifecycle and asset registry tables and preserve compatible ACL records. Obsolete CI3 and unused CI4 session tables can be removed because session state is intentionally ephemeral and native sessions use the configured filesystem handler. Take a logical backup and run upgrade tests on real anonymised schema copies before any destructive migration.

## Schema ownership and verification

The schema definition separates CMS bootstrap tables from tables owned by a
bundled module. The schema step verifies the core subset after native CI4
migrations. Finalization verifies the complete set only after every discovered
module has completed its own lifecycle. Missing tables and obsolete legacy
tables abort installation before `installed.lock` is written. Required columns
are verified as well, so an outdated partial table cannot pass installation and
fail later inside a module.

The obsolete set includes the removed role graph, database session tables,
raw-IP login/visitor tables, the former page-account access table, and replaced
Donate/Store ledgers. The verifier never drops an unknown table. Destructive
upgrade cleanup remains in explicit versioned migrations so existing data can
be transformed first.

### Migration-owned lifecycle tables

Native CI4 migrations create `fg_package_installations` and
`fg_asset_registry`. Module and theme state share the typed package registry;
filesystem locks are used for lifecycle and asset synchronization, so no
database lock table is required. Activation state is never derived from a
writable package manifest.

### Existing sensitive tables to preserve/test

`account_data`, `password_recovery_key`, all `acl_*` tables, `realms`, `logs`, `email_log`, `order_log`, `vote_log`, and all content/admin configuration tables need migration fixtures and rollback plans. The raw-IP `failed_logins` table is not preserved: native authentication uses only the HMAC-IP-based `fg_login_attempts` table, and a one-way migration removes the obsolete table. The Donate migration imports `paypal_logs` once into the gateway-neutral `donations` ledger and then drops the legacy table; payment confirmation and point crediting are transactional and idempotent.

## Transaction boundaries

Use a CMS connection transaction for module activation metadata, permission registration and asset registry state. File publication cannot share the SQL transaction; compensate safely: publish atomically first, then commit the registry, and reconcile untracked files on the next targeted sync. For stores, donations, votes and password recovery define their own idempotency keys/transactions rather than treating framework migration as a behaviour change.
