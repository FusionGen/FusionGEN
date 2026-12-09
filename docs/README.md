# FusionGEN documentation

This directory is the canonical, version-controlled FusionGEN documentation.
Published wiki pages should be generated from or linked back to these files so
the documentation changes with the code it describes.

## Operators

- [Installation](installation/installation.md)
- [Upgrade an existing v2 database](installation/v2-upgrade.md)
- [Configuration](configuration/configuration.md)
- [Administration and maintenance](administration/operations.md)
- [Per-database backup schedules and retention](operations/database-backups.md)
- [Common problems](troubleshooting/common-problems.md)

## Developers

- [Optional local development](development/local-development.md)
- [Architecture](development/architecture.md)
- [Bundled module inventory](migration/02-module-inventory.md)
- [Module development](development/module-development.md)
- [Configuration, services, and events](development/configuration-services-events.md)
- [Smarty, assets, and localization](development/smarty-assets-localization.md)
- [Databases, realms, and emulators](development/database-realms-emulators.md)
- [Security and performance](development/security-performance.md)
- [Testing and releases](development/testing-release.md)
- [AI module development prompt](development/AI_MODULE_PROMPT.md)
- [Copyable example module](../examples/modules/example/README.md)

## Technical references

The following implementation references retain their existing paths under
`migration/`. They describe the native v3 runtime, not an unfinished framework
migration or an instruction to run old v2 modules.

- [Theme rendering and module overrides](migration/03-theme-system.md)
- [Asset publication and package lifecycle](migration/04-asset-system.md)
- [Database ownership and realm connections](migration/06-database.md)
- [Routing](migration/07-routing.md)
- [Authentication, sessions, and permissions](migration/08-authentication.md)
- [Signed updates and release publishing](migration/09-composer-and-updates.md)
- [Module localization](migration/11-localization.md)
- [Theme localization](migration/12-theme-localization.md)
- [Module uploads](migration/13-module-upload.md)
- [Installer internals](migration/14-installer.md)
- [Module configuration fields and storage](migration/14-module-configuration.md)
- [Sidebox providers](migration/15-sideboxes.md)
- [Donate gateways](migration/16-donate-module.md)
- [Store checkout](migration/17-store-module.md)
- [Emulator capabilities](migration/18-emulators.md)
- [Vote providers](migration/18-vote-module.md)

## Documentation rules

1. Document the behavior that exists in the same change that introduces it.
2. Prefer exact class names, routes, and file locations over screenshots alone.
3. Never publish credentials, private signing keys, or real account data.
4. Mark proposed APIs as proposals. Do not document an unimplemented lifecycle
   as if it were available.
5. Keep examples valid on both Windows and Linux. File and directory case must
   always match exactly.
