# FusionGEN documentation

Choose the guide for your task. Site operators do not need to read the developer
or technical-reference sections to install and use FusionGEN.

## Install and run a site

1. [Install FusionGEN](installation/installation.md) — shared hosting, Apache,
   Nginx, IIS, permissions, and the browser installer.
2. [Upgrade a v2 database](installation/v2-upgrade.md) — import a verified copy
   without changing the original database.
3. [Configure your site](configuration/configuration.md).
4. [Use the ACP and maintain your site](administration/operations.md).
5. [Configure database backups](operations/database-backups.md).
6. [Troubleshoot common problems](troubleshooting/common-problems.md).

## Develop and contribute

- [Optional local development](development/local-development.md)
- [Architecture](development/architecture.md)
- [Module development](development/module-development.md)
- [Configuration, services, and events](development/configuration-services-events.md)
- [Smarty, assets, and localization](development/smarty-assets-localization.md)
- [Databases, realms, and emulators](development/database-realms-emulators.md)
- [Security and performance](development/security-performance.md)
- [Visible AJAX error handling](development/ajax-error-handling.md)
- [Testing and releases](development/testing-release.md)
- [Copyable example module](../examples/modules/example/README.md)
- [AI module development prompt](development/AI_MODULE_PROMPT.md)

## Technical reference

These pages describe the current implementation, not an unfinished migration.
Use them when extending or investigating a specific subsystem.

- [Bundled module inventory](reference/module-inventory.md)
- [Themes and module view overrides](reference/theme-system.md)
- [Asset publication and package lifecycle](reference/asset-system.md)
- [Database ownership and realm connections](reference/database.md)
- [Routing](reference/routing.md)
- [Authentication, sessions, and permissions](reference/authentication.md)
- [Signed updates and release publishing](reference/composer-and-updates.md)
- [Module localization](reference/module-localization.md)
- [Theme localization](reference/theme-localization.md)
- [Module uploads](reference/module-upload.md)
- [Installer internals](reference/installer.md)
- [Module configuration fields and storage](reference/module-configuration.md)
- [Sidebox providers](reference/sideboxes.md)
- [Donate gateways](reference/donate-module.md)
- [Store checkout](reference/store-module.md)
- [Emulator capabilities](reference/emulators.md)
- [Vote providers](reference/vote-module.md)

## Maintaining these guides

This directory is the canonical, version-controlled documentation. Link wiki
pages back here so guides stay aligned with the code.

- Document existing behavior; mark proposed behavior explicitly.
- Update affected guides and links with code changes or file moves.
- Keep examples valid on Windows and Linux, including exact path casing.
- Never publish credentials, private signing keys, or real account data.
