# FusionGEN v2 database import

In the browser installer, open **Databases → Import FusionGEN v2**. This option is
available only while `writable/install/installed.lock` is absent. Never remove an
existing production lock to perform an upgrade; deploy v3 in a separate directory.

## Before starting

1. Back up the old CMS database and files. Pause writes to the old CMS (including
   callbacks, workers and administrative edits) for the duration of import/cutover.
2. Provide source CMS credentials with **SELECT only**. All source operations are
   SELECT/SHOW plus session settings; the source is never altered or locked by the importer.
3. Create a separate, entirely empty target CMS database. Give its user the DDL/DML
   rights required for migrations. Source, authentication, world and characters
   database names cannot be used as targets, even on different hosts.
4. Configure the existing authentication database separately. It is tested for
   connectivity but neither its schema nor its records are migrated.

## What the importer does

- Inventories ordinary InnoDB/MyISAM tables, including custom module/reference
  tables. Views, generated columns and external storage require manual migration.
  Triggers, routines and events are deliberately not imported or executed.
- Copies table definitions and rows into the target. Foreign-key declarations
  from the source are not copied (in particular, none may reference a source schema).
  New native migrations create their own constraints. Original secondary indexes remain.
- Copies in bounded batches via CSRF-protected requests, checks exact row counts
  and order-independent per-row SHA-256 content fingerprints, re-reads the source,
  and checks that its schema/counts have not changed. For MyISAM this is still a
  best-effort snapshot unless writes are paused; it is not an online backup guarantee.
- Seeds only absent tables, never runs the fresh installer's DROP statements
  against imported data, and executes native migrations using an explicit target
  connection. No SOAP commands or point awards are triggered by the importer.
- Keeps inert `fg_v2_legacy_*` audit copies of retired tables and selected content
  before irreversible conversions; imports legacy donation/order history into
  the native ledgers, translates ACLs and content, encrypts realm credentials with
  a new target key. These audit copies can contain personal data and must be
  protected and removed according to the operator's retention policy.
- Checks the complete native schema and every account ID/VP/DP balance. A failed
  or uncertain write stops the import; it is never blindly replayed.
- Writes the new private `connections.php` only after verification and an explicit
  **Use verified copy** action. Continue with realm review, CMS/owner settings and
  final installation. Missing v2 expansion metadata is inferred for unambiguous
  core families (e.g. SkyFire → MoP); review the values for custom/multi-version cores.

On the **Website settings** step, select the old `application/config/fusion.php`
to preselect its literal `max_expansion` value for new website accounts. The
browser reads the file locally; neither the file nor its other settings are
uploaded. If you only have the SQL backup or the value cannot be read, choose
the account expansion manually. Saving this setting during installation does
not update any existing authentication accounts.

Private job files live outside the web root under `writable/install/upgrades`,
use restrictive permissions and a random, session-owned identifier. Their source
credentials and encryption key are removed on failure or activation; expiry is
24 hours (expired state is scrubbed when accessed). Inactive abandoned files should
also be deleted by the operator. Do not copy job files into public storage or Git.

After failure, the source remains untouched, the existing CMS configuration is
unchanged and the target remains an incomplete, non-active copy. Preserve it for
diagnosis or remove it manually, then restart with another empty database. A page
reload can continue a checkpointed run; an uncertain write requires a fresh target.

## Not included

Other PHP/module configuration, custom module code, themes, avatars, attachments and
other files must be ported/transferred separately. Database-table preservation
does not make old CI3 PHP code compatible with CI4. Old sessions are not reused.
Emulator-side TOTP settings remain in the untouched authentication database;
custom CMS-only two-factor extensions and recovery-code schemes need review.

## Tests

Disposable local fixture (no production rows):

```powershell
C:/xampp/php/php.exe tests/v2_upgrade_contract.php --local-copy --connections=C:/xampp/htdocs/app/Config/connections.php
```

The contract creates uniquely named local databases, covers balances, zero IDs,
BIT/binary data, multilingual pages, ACL conversion, realm encryption, concurrent
requests, changed sources, unsupported objects and interrupted writes, and drops
only its own test databases. Production exports must stay outside the repository
and public paths. Use the opt-in rehearsal helper for a private full database copy.

```powershell
C:/xampp/php/php.exe tests/v2_upgrade_rehearsal.php --local-copy --connections=C:/xampp/htdocs/app/Config/connections.php --dump=C:/private/v2-copy.sql.gz
```

The helper imports only into generated local fixture database names and drops its
created databases afterwards unless `--keep-copy` is explicitly supplied. It never
overwrites the supplied connection file. Do not pass an untrusted SQL dump.
