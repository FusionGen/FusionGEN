# Architecture

FusionGEN v3 is a native CodeIgniter 4 application. Smarty renders public and
administration views. There is no CodeIgniter 3 compatibility layer and modules
must not depend on legacy controllers, models, loaders, or globals.

## Runtime boundaries

- `app/` contains the CMS kernel, shared services, filters, installation code,
  realm registry, emulator contracts, security infrastructure, and global
  language resources.
- `modules/<slug>/` contains independently discoverable features.
- `themes/<slug>/` contains public or ACP presentation and optional module view
  overrides.
- `public/` is the web root and contains published assets, not editable module
  source.
- `writable/` contains runtime state, logs, caches, sessions, backups, and the
  installation lock.
- `examples/` contains reference packages and is never runtime-discovered.

## Dependency direction

A module may depend on stable CodeIgniter and FusionGEN services. The application
kernel must not gain a hardcoded factory, route, or controller branch for every
third-party module. Optional module services are resolved with
`module_service('<slug>', '<service>')` from the module's own
`Config/Services.php`.

Cross-module dependencies should be rare, explicit, and documented. A required
module must fail with a clear compatibility error rather than a PHP fatal error.

Controllers coordinate HTTP input and output. Infrastructure classes access
databases or external services. Small immutable result objects carry structured
data. Smarty templates present already-authorized data and must not perform
database access.

## Package discovery

Module discovery accepts only lowercase slugs matching
`^[a-z][a-z0-9_-]*$`, ignores links, verifies the path remains below the module
root, decodes `manifest.json` strictly, and validates its metadata before any
module code is used.

The namespace is derived automatically. For example:

```text
modules/example_module  -> Modules\ExampleModule
modules/store           -> Modules\Store
```

Do not put namespaces, service providers, route providers, configuration, or an
enabled flag in the manifest.

## Module database lifecycle

The module manager discovers, installs, migrates, enables, disables, and
publishes assets. Module migrations are detected by convention under
`Database/Migrations`, use a module-specific CI4 migration namespace, and run
before activation becomes visible. Disabling preserves data. Only an explicit
module-data uninstall executes `down()` migrations.

Because MySQL DDL is not universally transactional, migration `up()` methods
must be retry-safe. FusionGEN compensates completed migrations in reverse order
when a later activation step fails and leaves the module disabled if recovery
cannot be completed safely.
