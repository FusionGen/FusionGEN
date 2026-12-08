# Testing and releases

## Minimum verification

Before releasing a module:

1. lint every PHP file with the supported PHP version;
2. check JavaScript syntax;
3. validate JSON manifests strictly;
4. run module-specific contract tests;
5. run the complete FusionGEN contract suite;
6. run `git diff --check`;
7. test on Windows and Linux with case-sensitive paths in CI;
8. test installation, enabling, disabling, asset synchronization, and update;
9. test with an anonymous visitor, normal account, permitted group member, and owner;
10. test an offline realm and malformed external responses.

Tests cover behavior, not only the presence of class names. Include success,
validation failure, permission denial, CSRF failure, missing data, duplicate
requests, external timeout, and rollback paths.

Package lifecycle checks must cover adding, enabling, disabling, re-enabling,
and removing a package; changed and deleted assets; theme switches; forbidden
paths and executable assets; and concurrent publication without partial files.
Unchanged assets must not be recopied, and changed content must change its
versioned URL. Disabling a package must preserve business and account data.

Theme changes also need browser checks of menus, forms, sideboxes, dialogs,
AJAX responses, and responsive layouts. Contract tests alone do not prove
visual parity, production deployment, or live emulator behavior.

Run the isolated PHP and JavaScript contracts with:

```sh
php tools/run_contracts.php
composer validate --strict
composer audit --locked --no-interaction
composer check-platform-reqs --lock
```

The runner rejects PHP warnings as well as nonzero exit codes. Database tests are
explicitly separate, not silently counted as successful when their opt-in flags
are absent:

```sh
php tests/run_database_contracts.php --local-copy --connections=/private/local/connections.php
```

Only a local MySQL/MariaDB endpoint is accepted. These tests create randomized
fixture databases for fresh installation, v2-copy migration, Battle.net registration
and native backups, then drop only those fixtures. The fresh installer also gets a
private application/configuration directory because migrations may create encryption
keys. Never use a production endpoint. CI supplies disposable credentials through
`FG_TEST_DB_HOST`, `FG_TEST_DB_USER`, `FG_TEST_DB_PASSWORD` and `FG_TEST_DB_PORT`.

The reusable verification workflow tests PHP 8.2/8.4 on Windows/Linux and runs the
DB contracts against disposable MySQL/MariaDB services. Signed releases depend on
both jobs passing. Before tagging, `fusiongen.json` must contain a stable semantic
version, the newest application migration and the exact locked CI4 version. Setting
this metadata does not publish a release; publishing still requires a matching Git
tag and the protected signing key.

The 23 emulator contracts validate logical mappings and diagnostic database
ownership, including absent Auth-only tables in realm databases. They do not prove
compatibility with every historical or customized emulator schema. Test the actual
core/database versions you intend to support before advertising them as verified.

Optional theme links use `service('moduleAvailability')->canAccess($module, $permission)`
through the renderer's `moduleAccess` view data. Use the existing runtime registry
and ACL, not a second manifest loader. Missing/disabled modules and denied permissions
must hide links; hiding a link never replaces server-side route authorization.

## Versioning

Use semantic versions for modules. Increment:

- major for incompatible public contracts or data changes;
- minor for backward-compatible functionality;
- patch for backward-compatible fixes.

A release must state its minimum and maximum tested FusionGEN version, PHP
versions, supported emulators, schema changes, configuration additions, and
upgrade/rollback behavior. The current manifest validator does not yet enforce
all of this compatibility metadata, so public third-party releases should wait
for that contract.

For a module that owns CMS tables, also verify that a clean enable applies every
module migration, a repeated enable has no pending work, disable preserves the
data, and explicit uninstall runs every `down()` migration. Released migration
files are immutable package history and must remain in later archives.

## Package layout

A module ZIP contains exactly one lowercase root directory and its
`manifest.json`. Do not include Git metadata, tests containing secrets, local
operator config, logs, caches, published assets, node dependencies, temporary
archives, or private signing keys.

Public release archives and update manifests should be signed. Signature
verification uses a public key distributed with FusionGEN. The private signing
key exists only in the release environment or protected GitHub Actions secret.

## Updates

An update may replace application code and `.dist` defaults. It must preserve
active operator configuration, credentials, uploaded content, themes explicitly
marked as operator-owned, and runtime data. SQL changes require ordered,
idempotent migrations with a recorded version and a recoverable failure path.
