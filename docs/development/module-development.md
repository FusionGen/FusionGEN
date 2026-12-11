# Module development

The copyable reference is in `examples/modules/example/`. Copy the `example`
directory to `modules/example`, reconcile modules in the ACP, and enable it.

## Recommended structure

```text
modules/example/
├── Assets/
│   ├── css/example.css
│   └── js/example.js
├── Config/
│   ├── Configuration.php
│   ├── Routes.php
│   ├── Services.php
│   ├── Settings.php
│   └── Settings.php.dist
├── Database/Migrations/
├── Controllers/
├── Infrastructure/
├── Language/{en,fr,es,ro,de}/Example.php
├── Views/
└── manifest.json
```

`src/` is not required. The module root is its PSR-4 namespace root.

FusionGEN does not require a platform-owned signature for third-party modules.
Independent developers may distribute free or commercial modules themselves.
Every uploaded archive still passes the same path, manifest, executable-file,
asset and migration validation before an administrator can enable it. Release
signatures elsewhere in this documentation protect official FusionGEN core
updates, not third-party modules.

## Manifest

The manifest contains package metadata, permission definitions, and optional
ACP navigation. It does not contain runtime settings or group assignments.

```json
{
    "name": "Example.manifestName",
    "version": "1.0.0",
    "description": "Example.manifestDescription",
    "platform": {
        "fusiongen": ">=3.0.0-dev",
        "php": ">=8.2.0",
        "codeigniter": ">=4.7.0,<5.0.0"
    },
    "requires": {
        "admin": ">=2.6.0"
    },
    "permissions": {
        "view": {
            "default": true,
            "description": "Example.permissionView"
        }
    }
}
```

Names and descriptions are language keys. Permission names begin with a letter
and contain only letters, digits, `_`, and `-`. Every permission requires a
boolean `default` and a translated description.

optional `platform` object declares runtime compatibility. Supported keys are
`fusiongen`, `php`, and `codeigniter`; constraints use comparison operators and
comma-separated ranges. Upload and activation reject incompatible modules
before their code, migrations, or assets are used.

`requires` is optional and contains only real cross-module dependencies. The
key is the lowercase dependency slug and the value is `*`, an exact version,
or one or more comma-separated `version_compare()` constraints such as
`>=1.8.0,<2.0.0`. Enabling a module automatically enables compatible
dependencies first. A required module cannot be disabled while an enabled
dependent still uses it. Missing dependencies, incompatible versions, and
dependency cycles fail closed before module PHP is loaded.

Runtime grants are assigned directly to groups in the ACL tables. ACP
navigation links reference a named module route and one permission from the
same manifest.

ACP sections may opt into a shared accordion with a stable `"group": "website"`
identifier and a module-local translated label such as `"label": "Example.websiteSection"`.
Group identifiers use lowercase letters, digits, underscores or hyphens, start
with a letter, and are at most 64 characters. Links are permission-filtered
before grouping; empty sections remain hidden. Without `group`, a section stays
independent even when another section has the same translated label. The first
visible contributor supplies the shared label and icon.

## Module database migrations

Module-owned CMS schema belongs in `Database/Migrations` and follows the native
CI4 timestamped migration convention. No manifest switch or central service
entry is required. FusionGEN detects the directory automatically and records
the module namespace in CI4's migration history.

Existing files under `app/Database/Migrations` are immutable FusionGEN upgrade
history. Do not move, copy, or rename an already released app migration into a
module: CI4 includes the namespace in its migration identity and would treat
the moved file as different work. From the module-migration cutover onward,
every new schema change owned by a module belongs only in that module's
`Database/Migrations` directory.

Pending migrations run before assets are published and before the module is
marked enabled. If a later activation step fails, migrations applied during
that attempt are rolled back in reverse order. Disabling a module never changes
its data. Only the explicit ACP uninstall action or
`php spark modules:uninstall <slug> --force` runs all of the module's `down()`
methods.

Migration rules:

- change only the CMS database; realm, character, world, and authentication
  schemas remain owned by their emulator;
- do not override the migration constructor or set `$DBGroup`; FusionGEN pins
  module migrations to the CMS `default` database group;
- make `up()` safe to retry after an interrupted MySQL DDL operation;
- implement a matching `down()` and clearly treat it as destructive;
- never rename or remove an already released migration file;
- never create or alter tables from a controller, service constructor, event,
  Smarty template, or page request.

The module ZIP upload itself remains inert. Initial migrations execute only
when an authorized administrator enables the module. Pending migrations of an
already enabled module are reconciled after signed FusionGEN updates and by the
explicit lifecycle reconciliation command. Re-enabling a module after
uninstalling its data applies its migrations again.

## Controllers and routing

`Config/Routes.php` is not required in every module. A module containing only
intentional convention endpoints can implement `AutoRouteController` and omit
the route file completely.

Use `AutoRouteController` only for intentionally public convention endpoints.
The registrar rejects administrative controllers; ACP endpoints always require
explicit module routes with their exact deny-by-default permission.
The method prefix defines the verb:

```text
getIndex()      -> GET  /example
getStatus()     -> GET  /example/status
postSubmit()    -> POST /example/submit
deleteEntry()   -> DELETE /example/entry
```

Only public methods declared by the opt-in controller are registered. The route
registrar applies the module's `view` permission. Never expose helper methods as
public.

Use `Config/Routes.php` only for named routes, path parameters, callbacks,
webhooks, aliases, ACP pages, or endpoints that need a different permission.
The route file is discovered automatically; no central CMS route file is edited.
The example includes it because its manifest needs the named
`example.admin.index` ACP route. Its three public routes are generated without
entries in that file.

Administrative controllers end in `AdminController` and render through
`Modules\Admin\Services\AdminPageRenderer`. The global admin-area filter then
recognizes them and applies the ACP PIN automatically. Routes still require
authentication and the exact module permission.

Rich-text administration forms opt into the shared FusionEditor without adding
their own editor dependency:

```php
return $this->renderer->render(
    $views,
    'admin_form.tpl',
    $data,
    title: $heading,
    locale: $this->request->getLocale(),
    fusionEditor: true,
);
```

Mark each matching Smarty field with `data-fusion-editor`. The editor is loaded
only on opted-in pages, initializes language tabs lazily, works without a cloud
service, and preserves the underlying textarea as its no-JavaScript fallback.
Always sanitize submitted rich HTML with `service('cmsHtmlSanitizer')` before
storing it and again before creating a trusted rendered value. Do not add editor
buttons for markup that the sanitizer rejects.

## HTTP responses

- HTML pages render a module Smarty fragment and wrap it with the public or ACP
  renderer.
- JSON endpoints return a stable object shape, an appropriate status code, and
  `X-Content-Type-Options: nosniff` where useful.
- An unauthenticated protected page uses the shared login-required behavior.
- A missing record throws CI4's `PageNotFoundException`; the application-level
  404 override renders the translated error page.
- Do not expose exception messages, SQL, file paths, or external response bodies
  to visitors.

## Input validation

Always build a normalized input array and pass it to CI4 `validateData()`. Apply
length and allow-list rules before calling a repository or external service.
Validation belongs on the server even when JavaScript validates the same field.

State-changing forms and AJAX requests use the global CI4 CSRF protection.
Authorization is checked server-side for every endpoint; hiding a button is not
authorization.

## Outgoing email

Modules enqueue validated `FusionGen\Email\EmailMessage` objects through
`service('queuedMailDispatcher')->enqueue($message)`. Do not call the synchronous
`fusionMailDispatcher` from a controller or page request. The shared queue
encrypts its payload, applies leases and retries, and is processed after the
response or through the request-driven browser fallback. A module neither needs
a cron job nor an entry in central `Services.php`.
