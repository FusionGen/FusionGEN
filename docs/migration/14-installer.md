# Native CI4 installer

CMS/Auth settings are written as an encrypted envelope in private
`app/Config/connections.php`, with a separately generated private
`app/Config/connections.key.php`. Back up both files. The browser installer
requires neither a shell nor `spark serve`. Existing installations can protect
their config from ACP settings or through the normal update migration.

The installer is available only while `writable/install/installed.lock` does not exist. Before that marker, CI4 registers only the explicit installer routes and does not load database-backed modules. Completion creates the marker atomically; the final installer step must do this only after schema migrations, realm creation, initial owner creation and package reconciliation succeed.

The first native step performs preflight checks and accepts separate CMS and
shared authentication connections through a normal CI4 form with global CSRF
and `validateData()`. It tests both connections before atomically writing the
ignored `app/Config/connections.php`. A repeated installation attempt replaces
that file safely while preserving a valid existing realm-encryption key.
Credentials are never put in `.env.example` or in a URL.

The schema step imports the fixed CMS base schema only when the configured CMS database has no tables. The confirmation is a CI4 form protected by CSRF and `validateData()`; a non-empty database is rejected rather than dropped or overwritten. The realm step then records one realm at a time, so a site can add any number of world/character connections and emulator selections to the CMS `realms` table. It verifies the separate world and character databases before inserting an allowlisted emulator configuration. The existing realm table remains the canonical multi-realm source; no global realm environment variable is created.

After base-schema import, the installer applies native CI4 migrations and
verifies the core tables and columns against the canonical ownership
definition. The owner step requires at least one realm and chooses an existing
account from the separate authentication database; it never accepts that
account's password. It
adds a missing `account_data` profile and writes only the account ID and
username to ignored `app/Config/owner-config.php`. Finalization activates module
migrations, verifies every required module table and column, bootstraps owner
permissions, and only then creates the installation lock.

The database step also generates the private realm-credential encryption key
in ignored `app/Config/connections.php`. The realm step tests both game
databases. If console settings are entered, it additionally sends the
health-check command declared by the selected emulator (currently
`.server info`) through that emulator's SOAP/RA transport before saving
encrypted credentials. A failed console probe warns but does not block setup,
because the realm may legitimately be offline during installation.
