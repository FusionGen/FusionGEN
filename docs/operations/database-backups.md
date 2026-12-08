# Per-database backups

Open **Administration → Backups** (`/admin/backups`). The operator needs
`admin.manage_backups` and the normal authenticated ACP/PIN session.

Each configured physical database has its own automatic toggle, interval in
minutes (1–525600), and maximum retained backups (1–1000). CMS and Auth come
from the normal connection configuration; Characters and World come from the
realm configuration. Passwords are never entered in this form. Identical host,
port and case-sensitive database name share one policy, regardless of role or
database username. DNS aliases are not guessed: use identical endpoints when
sharing a database. New realm/auth targets start disabled. CMS initially inherits
the legacy `automatic`, `interval_hours`, and `max_keep` defaults until saved here.
Changing a database endpoint/name creates a new target; its old files are not
deleted or assigned to the new database.

## Automatic operation — no cron job

There is no cron job or Windows scheduled task to install. PHP-FPM/LiteSpeed
schedule work after the HTML response is sent and the visitor session is closed.
XAMPP/other SAPIs load a theme-independent local script, which sends a separate
background request after the page has loaded and checks again once per minute
while the page is visible. It does not hold the visible page open waiting for SQL.
This fallback needs JavaScript. Both paths share the same runner lock, per-database
intervals, policies and retention. Only one database is attempted per background
run; the least recently attempted targets go first so failures do not starve others.

Without visits or a visible open browser page, no backup starts. An overdue backup
waits until the next visit/check; exact wall-clock execution while the site is idle
is not promised. Automatic work pauses during maintenance/updates. Host-enforced
PHP/FPM/webserver termination limits can still interrupt a large dump; allow enough
worker time. One PHP worker remains occupied while the native dump runs.

The following commands remain available for optional manual execution/diagnostics:

```sh
php spark backups:run
php spark backups:run --dry-run
```

`--dry-run` discovers/list due target IDs but never exports, rotates, or consumes
requests. A manual ACP request is queued for the next background run, even when its
automatic toggle is disabled. A failing target does not stop other targets.
The optional CLI command exits nonzero if any dump failed; monitor the ACP status
and CI4 logs for automatic failures.

The public maintenance transport accepts only a short-lived HMAC-signed, one-use
ticket for already-due work. It cannot choose targets, commands, credentials or
policies. Only its exact POST route replaces session-CSRF verification with this
capability; normal ACP mutations retain PIN/permission/CSRF protections. Browser
requests omit account cookies and cannot rotate a visitor form's CSRF token. Ticket
issuance is throttled, and the existing runner lock prevents overlapping exports.

## Native client and consistency

Install a compatible **mysqldump** / **mariadb-dump** native executable. Set
`dump_binary` and optionally `dump_timeout_seconds` in `modules/admin/Config/Backups.php`.
An empty binary setting auto-detects the normal XAMPP/system location and then PATH.
No Composer package is needed. Shell scripts, BAT/CMD commands, arbitrary arguments,
non-MySQLi drivers, DSNs and failover configurations are rejected.
Use the matching client vendor/version, especially with TLS. Existing CI4 TLS
certificate/verification settings are forwarded; unsupported client options fail
the dump rather than silently downgrading security.

Exports always use `--single-transaction --quick --skip-lock-all-tables --skip-lock-tables`.
There is no server-wide read-lock option or storage-engine rejection. Old saved
`lock_tables` settings are ignored and removed on the next policy save. InnoDB
uses a transaction snapshot; MyISAM, Aria, MEMORY and other nontransactional
tables are exported best-effort and may be inconsistent if writes occur during
the dump. Successful completion and file integrity do not prove logical consistency.
For a consistent mixed-engine backup, pause writes in maintenance or use an
appropriate database-server backup strategy. Do not perform DDL during a dump.
Stored routines, events and triggers are included; the backup account needs their
export privileges as well as table/view access. A failed/missing client or privilege check
does not count as a completed backup and never rotates previous backups.

Each database is backed up independently. This does **not** provide one coordinated
point-in-time recovery snapshot across CMS/Auth/Characters/World. For coordinated
game-state recovery arrange maintenance/quiescing or a dedicated database-server
backup strategy. See the [MySQL dump documentation](https://dev.mysql.com/doc/refman/8.0/en/mysqldump.html).

## Storage, rotation and recovery

Files and validated policies live under private `writable/database-backups/`.
Keep this directory inaccessible through the web server (including Nginx, where
`.htaccess` is not used) and restrict filesystem access to the deployment account.
Passwords go only into short-lived private option files, never command-line
arguments, UI output, policies, process diagnostics or logs. Files are plain SQL,
not encrypted at rest. Use encrypted disks/off-server backup transport as needed.
The runner removes its temporary files on ordinary failure/timeout. After a forced
OS/process kill, review the private directory for abandoned credential/partial files.

Completed dumps have signed metadata and a SQL HMAC tied to the deployment's
encryption key. Keep that key separately backed up. ACP downloads verify both.
Only completed, signed files for the same target enter rotation; other databases,
unrecognized files, failed dumps and legacy restore points are not pruned. Lowering
a limit is non-destructive until a new successful backup. Invalid metadata is left
untouched for operator investigation. Retention cleanup errors are logged for retry.

The existing CMS restore/update checkpoints remain separately listed and governed
by their legacy retention. They are not interchangeable with the new native dumps.
New dumps intentionally have no one-click live database restore: download, test
restoring on an isolated server, and arrange maintenance before a real recovery.
Do not restore signed CMS checkpoint SQL into a realm database or vice versa.

For the subprocess security model see [PHP proc_open](https://www.php.net/manual/en/function.proc-open.php).
