# Administration and maintenance

## Access control

Module permissions are declared in each module's `manifest.json`. Actual grants
are assigned directly to groups in the ACL database tables, and accounts are
added to those groups. A module must not hardcode an account, GM rank, or owner
as a substitute for permission checks.

The ACP is protected in layers:

1. the route or automatic convention requires the module permission;
2. authentication is required for administrative mutations;
3. the global admin-area filter detects ACP controllers and applies the
   personal ACP PIN challenge;
4. CI4 CSRF protection covers state-changing browser requests;
5. sensitive changes are written to the audit log.

Accounts without an ACP permission must not be shown the PIN page. They receive
the public not-found behavior instead.

## Modules and themes

Installing a module archive only places a validated, single-root module in the
lowercase `modules/` directory. Enabling it registers its namespace, publishes
its safe assets, registers its routes and events, and stores its installation
state. Disabling a module removes published assets but must not silently delete
ACL assignments or business data.

Themes use the lowercase `themes/` directory. A theme can replace a module
Smarty template through its module override directory without changing the
module source.

## UCP navigation

The user-control-panel navigation is stored in `menu_ucp` and managed at
`/admin/ucp-menu`. It is not hardcoded in a controller or module configuration
file. Each entry has multilingual JSON text, a local path or HTTPS URL, an
allowlisted icon, a numeric group, an enabled state, and an optional
`module.permission` requirement.

Only permissions declared by enabled module manifests can be selected in the
ACP. At runtime an entry with a permission is hidden unless the signed-in
account has that permission. New modules can therefore add a link through the
ACP without changing FusionGEN core files. Group order and entry order are
independent, and moving an entry never crosses its configured group.

## Background maintenance

Automatic update checks and database backups may be scheduled from ordinary requests.
No cron job is required. PHP-FPM/LiteSpeed detach the response first; other SAPIs use
a separate background browser request after the page has loaded.
Visitors must not see maintenance output or experience a different page response.

Maintenance work must use a lock, short scheduling checks, bounded execution,
and logs that contain no secrets. A normal page request must not start the same
backup or update job twice.

## Mail queue

FusionGEN stores outgoing activation, password-recovery and account-security
mail in the generic `fg_mail_queue` outbox. Payloads are encrypted with the private
installation key, so recipients, usernames, reset requests, IP data and message
content are not readable in the database. Password-reset tokens are generated
only by the worker and only for an account that exists; a raw token is never
placed in the queue.

PHP-FPM and LiteSpeed detach the response before processing a bounded batch.
Other SAPIs use a fire-and-forget browser request after the page is visible.
No cron job is required, no worker output is rendered, and database leases plus
a filesystem lock prevent duplicate delivery. Temporary failures use exponential
backoff; a permanently invalid job or a fifth failed attempt is quarantined and
purged after 30 days.

Administrators with `admin.manage_email` can inspect the latest 250 technical
job records on `/admin/email`. The ACP never decrypts or displays recipients,
tokens, IP addresses, subjects, or message bodies. Only failed jobs can be
released for another attempt or permanently discarded, and both mutations use
the normal ACP PIN, CSRF, audit, CI4 validation, and SweetAlert confirmation
layers.

## Backups

Backups must remain outside the public web root, display their size in a useful
unit such as MiB, and be protected by an ACP permission and PIN. Regularly test
restores. An untested backup is not a recovery plan.

At `/admin/backups`, configure each physical CMS/Auth/Characters/World database's
automatic toggle, minute interval and retention limit. Automatic work depends on visits
or a visible open browser page; `php spark backups:run` remains optional. See [per-database backups](../operations/database-backups.md)
for setup, privileges, shared databases, mixed-engine consistency limits and legacy checkpoints.
