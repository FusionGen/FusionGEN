# FusionGEN v3

FusionGEN v3 is an open-source website, account-management, and community
platform for World of Warcraft emulator projects. It combines a native
CodeIgniter 4 application with Smarty themes, independently discoverable
modules, explicit emulator definitions, multi-realm support, and a complete
administration panel.

> **Release metadata:** This source tree targets `3.0.0`. Version metadata alone
> does not publish a release or certify every deployment. Test installations and
> upgrades with backups in a separate environment before production use.

## Why FusionGEN v3 exists

FusionGEN v2 proved the original concept. FusionGEN v3 builds on those practical
ideas without keeping the legacy runtime. Its goal is a maintainable native
CI4 foundation on which operators can run multiple realms and developers can
ship modules without modifying central CMS files.

The rewrite deliberately preserves the useful product principles:

- editable Smarty themes and theme-specific module view overrides;
- self-contained modules with operator-owned PHP configuration files;
- database-backed groups and permission grants;
- multiple realms with emulator-specific behavior;
- familiar public, UCP, game-service, moderation, and ACP modules.

It deliberately does not preserve CI3 controllers, models, loaders, MX runtime
fallbacks, generic emulator schemas, or writable configuration inside module
manifests.

## Current highlights

| Area | FusionGEN v3 implementation |
| --- | --- |
| Runtime | Native CodeIgniter 4, PHP 8.2+, PSR-12 application code, Composer-locked dependencies |
| Presentation | Smarty 5, public and ACP themes, theme-owned module overrides, module CSS/JavaScript arrays |
| Rich content | Local multilingual FusionEditor, HTML Purifier allowlist, cached sanitized output, no editor CDN |
| Modules | Automatic discovery of controllers, services, events, routes, assets, migrations, configuration, and permissions |
| Realms | Multi-realm registry with separate auth, character, world, and console connections where supported |
| Emulators | 23 independent definitions; every table, column, query, credential scheme, and capability belongs to its core |
| Account security | Atomic rate limits, rotating remember-me tokens, device sessions, TOTP, one-time recovery codes, and security notifications |
| ACP security | Group permissions, personal rate-limited ACP PINs, TOTP step-up for sensitive actions, and mutation auditing |
| Store | Hierarchical category browser, cart checkout, free/VP/DP products, game items, and bounded CMS/auth/character actions |
| Payments and voting | PayPal-compatible multi-gateway donations, provider-bound callbacks, verified amounts, and transactional rewards |
| Operations | Request-driven mail queue and backups, file/data caches, AJAX sideboxes, logs, diagnostics, and signed-update preflights |

## Included functionality

FusionGEN provides the public website and management layer around one or more
game realms. Its modules cover common community functions such as:

- news, custom pages, menus, slides, and sideboxes;
- registration, login, profiles, account security, and a user control panel;
- online lists, armory search, character pages, tooltips, PvP rankings, and
  guild information;
- voting, multi-gateway donations, a hierarchical points store, teleports,
  level-up, and unstuck services;
- private messages, account activity, security and device management;
- moderator tools, administration, caches, queued email, backups,
  configuration, diagnostics, and signed updates.

The CMS does not replace the emulator or own its schemas. Every realm selects
an exact emulator definition, and that definition owns its table, column,
credential, and query mappings. Character and world databases may be hosted on
different servers.

## Design goals

- **Native CodeIgniter 4:** CI4 bootstrapping, services, validation, filters,
  routing, migrations, database APIs, and HTTP responses without a CI3 runtime.
- **Smarty remains the view layer:** themes and modules keep editable `.tpl`
  templates, including theme-specific module template overrides and a shared,
  locally hosted rich-text editor for trusted CMS content.
- **Modules stay self-contained:** controllers, views, assets, languages,
  configuration, services, permissions, and optional routes live with the
  module. A module does not require edits to a central service or route list.
- **Multi-realm by design:** realm selection, emulator type, and encrypted
  connection data remain realm records rather than global environment values.
- **Five shared locales:** English, French, Spanish, Romanian, and German are
  available to controllers, models, services, themes, and Smarty templates.
- **Secure defaults:** CI4 validation and CSRF protection, contextual output
  escaping, purified rich HTML, strict package validation, ownership and
  permission checks, encrypted realm credentials, outbound-host policies,
  path confinement, and fail-closed emulator capabilities.
- **Request-friendly performance:** structured caching, batched database reads,
  independently loaded AJAX sideboxes, bounded post-response background work,
  and short failure timeouts avoid making ordinary page requests wait on
  unavailable realms.

## FusionGEN v3 compared with FusionGEN v2

FusionGEN v3 is a rewrite, not an in-place framework upgrade.

| Area | FusionGEN v3 | FusionGEN v2 / legacy generation |
| --- | --- | --- |
| Framework | Native CodeIgniter 4 and PHP 8.2+ | CodeIgniter 3-era application and MX/HMVC conventions |
| Code structure | Namespaces, typed services, PSR-12, constructor dependencies, and explicit domain objects | Broad CI superobject, loaders, helpers, and legacy library conventions |
| Views | Smarty 5 with contextual escaping, trusted render types, theme overrides, and FusionEditor | Smarty-based legacy template integration and legacy TinyMCE wiring |
| Modules | Validated packages with automatic service, event, asset, route, migration, config, and language discovery | Modules depend on legacy controller/model/library loading conventions |
| Routing | Safe opt-in convention routes plus explicit special routes | Broad controller/method dispatch with fewer route boundaries |
| Validation | CI4 Form Validation on every submitted input contract | Validation behavior varies between legacy modules |
| Permissions | Manifest permission definitions; group grants remain in existing ACL tables | Legacy permission/group integration |
| Object access | Permission, ownership, realm, and record checks at the operation boundary | Primarily controller- and module-specific checks |
| Account security | Rotating remember-me tokens, TOTP, recovery codes, device sessions, notifications, and personal ACP PINs | Legacy login/session and shared ACP security patterns |
| Realm data | 23 independent emulator definitions and separately hosted auth/character/world connections | Runtime emulator files behind legacy database wrappers |
| Secrets | Installation-key encryption for realm and console credentials | Legacy configuration/database credential storage |
| Content | Five-locale JSON content, HTML Purifier, local rich editor, and sanitized trusted output | Language columns/files and module-specific rich-content handling |
| Background work | Request-driven post-response backups and encrypted mail queue; no cron required | Legacy request task system and synchronous/module-specific operations |
| Updates | Signed artifacts, filesystem preflight, backup, migration flow, and config preservation | Legacy updater and release procedures |
| Compatibility | v2 modules and PHP themes require a native v3 port | Existing v2 packages remain compatible with their original runtime |

The familiar product principles remain: Smarty themes, modular features,
editable PHP configuration, database-backed ACL grants, multi-realm support,
and emulator-specific behavior. Legacy PHP code itself is deliberately not kept
as a fallback.

## Security and operational boundaries

- The application layer is designed as native CI4 instead of retaining the
  established MX controller/model runtime.
- Package discovery validates manifests, names, paths, permissions, assets,
  dependencies, and route providers before activation. Assets are published
  through a confined registry and executable files are rejected.
- Realm database and console credentials are encrypted at rest with an
  installation-specific key and are decrypted only for the bounded operation
  that needs them.
- Each emulator owns its supported schema and operations. Unknown mappings do
  not fall back to supposedly universal table or column names.
- ACP access combines ACL authorization with a personal, rate-limited security
  PIN. Sensitive HTML and AJAX actions can additionally require TOTP; account
  security includes recovery codes, rotating remember-me tokens, session/device
  invalidation, and notifications.
- Store, donation, vote, UCP, message, GM, and ACP mutations apply record
  ownership or scoped permission checks instead of trusting submitted IDs.
- External HTTP clients use HTTPS host policies, bounded redirects and response
  sizes, TLS verification, and short timeouts. Filesystem writes reject unsafe
  paths and symbolic-link escapes.
- Rich HTML uses one explicit allowlist and trusted Smarty render type. The
  editor is local, lazily loaded, multilingual, and cannot enable markup the
  server would reject.
- The update design uses versioned database migrations, preflight checks,
  backups, and signed release artifacts. Local configuration is excluded from
  replacement.
- Store checkout and vote rewards use transactions and replay-resistant state;
  donation and vote callbacks have explicit provider verification rules.

These controls reduce specific classes of risk, but they are not a security
guarantee. Deployment configuration and third-party module quality remain part
of the security boundary, and FusionGEN v3 has not yet had the production
exposure of the established project.

## Requirements

- PHP 8.2 or newer;
- MySQL or MariaDB and an existing supported WoW emulator installation;
- a web server whose document root can point to `public/`;
- PHP extensions: cURL, Intl, MySQLi, OpenSSL, SOAP, mbstring, JSON, XML, ZIP,
  GMP, and GD.

The authoritative dependency versions are in [`composer.json`](composer.json)
and [`composer.lock`](composer.lock).

## Quick start

The standard installation runs in your browser on shared hosting, Apache,
Nginx, or IIS. SSH, a command-line PHP runtime, Git, and Composer are not required.

1. Download the matching official v3 package or the
   [v3 source archive](https://github.com/FusionGen/FusionGEN/archive/refs/heads/fgen_v3.zip).
2. Upload the complete application, including `vendor/` and hidden files, using
   SFTP/FTP or the hosting file manager.
3. Point the domain's document root to `public/` in the hosting panel and enable
   HTTPS. Never expose the application root or its private configuration.
4. Copy `.env.example` to `.env` outside the webroot and keep
   `CI_ENVIRONMENT = production` on public hosting.
5. Create an empty CMS database and its user in the hosting database panel.
6. Set the required writable paths and open `https://your-domain.example/install`.
   Follow the browser installer's requirements, database, realm, and owner steps.

The repository and official release archives include the complete locked
production dependency tree in `vendor/`; normal operators do not need Composer.
The installer verifies the concrete ZIP, GMP, QR-code, and HTML Purifier runtime
APIs. If a bundled dependency check fails, replace the complete `vendor/`
directory with the one from the same FusionGEN release instead of mixing files
from different versions.

Until `writable/install/installed.lock` exists, FusionGEN directs browser requests to
the installer. The installer creates the CMS connection, encryption material,
realm records, site configuration, initial owner assignment, and schema.

Do not put database passwords in `.env.example`, a module manifest, source
control, or documentation. CMS/auth connection settings belong to the ignored
connection configuration; realm/world/character connections belong to the CMS
`realms` table.

For Apache, Nginx, IIS, Linux permissions, Windows setup, production hardening,
and the complete installer flow, follow the
[installation guide](docs/installation/installation.md).

Optional Git and local development workflows are documented separately in
[local development](docs/development/local-development.md). They are not hosting
requirements.

## Project layout

```text
app/          CI4 application, shared FusionGEN services, config, and migrations
backups/      CMS backup archives created by the maintenance subsystem
docs/         Operator, developer, architecture, and migration documentation
examples/     Copyable native module example
install/      Fresh-install SQL and installer resources
modules/      Self-contained public, account, moderator, ACP, and sidebox modules
public/       Web document root and published browser assets
tests/        Executable architecture and behavior contracts
themes/       Public and administration Smarty themes
tools/        Release and maintenance tooling
writable/     Runtime cache, logs, sessions, temporary state, and installation lock
```

Directory and file names are case-sensitive. Use their exact spelling on both
Windows and Linux.

## Documentation

- [Documentation index](docs/README.md)
- [Complete Windows and Linux installation](docs/installation/installation.md)
- [Configuration](docs/configuration/configuration.md)
- [Administration and maintenance](docs/administration/operations.md)
- [Common problems](docs/troubleshooting/common-problems.md)
- [Architecture](docs/development/architecture.md)
- [Module development](docs/development/module-development.md)
- [Configuration, services, and events](docs/development/configuration-services-events.md)
- [Smarty, assets, and localization](docs/development/smarty-assets-localization.md)
- [Databases, realms, and emulators](docs/development/database-realms-emulators.md)
- [Security and performance](docs/development/security-performance.md)
- [Testing and releases](docs/development/testing-release.md)
- [AI module development prompt](docs/development/AI_MODULE_PROMPT.md)
- [Copyable example module](examples/modules/example/README.md)

## Developing a module

Start with `examples/modules/example/`. A basic public module needs a manifest,
controller, Smarty view, and translations. `Config/Routes.php` is optional for
safe convention endpoints and is required only when the module needs named or
special routes, URL parameters, callbacks, ACP endpoints, or different
permissions.

Runtime settings belong in the module's `Config/` directory, never in
`manifest.json`. Permission definitions belong in the manifest; administrators
assign those permissions directly to groups in the CMS ACL.

Modules that own CMS tables place native CI4 migrations in
`Database/Migrations`. Activation applies pending migrations automatically,
while ordinary deactivation preserves all module data. Database rollback is a
separate, explicitly confirmed uninstall action.

Read the [module development guide](docs/development/module-development.md)
before implementing a package. AI-assisted development should begin with the
[project prompt](docs/development/AI_MODULE_PROMPT.md), which records the same
security, localization, multi-realm, and emulator rules used by the native
modules.

## Tests and release integrity

Contract tests are ordinary PHP programs and can be run independently:

```console
php tests/module_discovery_contract.php
```

On Linux or another POSIX shell, run the complete contract suite with:

```console
for test in tests/*_contract.php; do php "$test" || exit 1; done
```

On Windows PowerShell:

```powershell
Get-ChildItem tests/*_contract.php | ForEach-Object {
    php $_.FullName
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}
```

Release tags trigger the signed-release workflow. Production installations
must use a verified release artifact and the locked Composer dependencies, not
an arbitrary development checkout.

## Security

- Keep `public/` as the only web-accessible document root.
- Use HTTPS, production mode, secure cookies, least-privilege database users,
  and restrictive filesystem permissions.
- Never use `chmod -R 777` or make the whole repository writable by PHP.
- Back up the CMS database, realm-credential encryption key, configuration, and
  uploaded content together. Encrypted realm credentials cannot be recovered
  without their installation key.
- Treat every third-party module and theme as executable application code and
  review it before installation.

Please report suspected vulnerabilities privately to the project maintainer;
do not publish credentials, exploit details, or real account data in a public
issue.

## Contributing

Keep changes focused, PSR-12 formatted, and compatible with both Windows and
Linux. New user-facing text requires all five locale files. New or changed game
database behavior requires explicit emulator mappings and fixtures; never add a
generic schema fallback. Add or update a contract test with every behavioral
change and update the matching documentation in the same commit.

## License and acknowledgements

FusionGEN v3 is licensed under the
[GNU Affero General Public License v3.0 or later](LICENSE).

FusionGEN builds on its project history. CodeIgniter, Smarty, emulator projects,
contributors, and community operators provide
valuable prior art and compatibility knowledge. Reused or adapted components
remain subject to their respective licenses and attribution requirements.
