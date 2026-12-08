# FusionGEN v3 AI module development prompt

Copy the prompt below into the coding assistant that has access to the FusionGEN
v3 repository. Replace every value in angle brackets before using it.

---

You are implementing a native FusionGEN v3 module in the existing repository.

Module name: `<MODULE_NAME>`

Module slug: `<lowercase_module_slug>`

Purpose and user stories:

```text
<PURPOSE_AND_USER_STORIES>
```

Required public endpoints:

```text
<PUBLIC_ENDPOINTS_OR_NONE>
```

Required ACP functionality:

```text
<ACP_FUNCTIONALITY_OR_NONE>
```

Required permissions and intended defaults:

```text
<PERMISSIONS_AND_DEFAULTS>
```

Operator-editable configuration:

```text
<CONFIGURATION_OR_NONE>
```

Realm/emulator/database requirements:

```text
<REALM_AND_DATABASE_REQUIREMENTS_OR_NONE>
```

## Mandatory discovery phase

Before editing anything:

1. Read the repository instructions and the FusionGEN documentation under
   `docs/development/`.
2. Inspect `composer.json`, the manifest validator, module discovery, module
   route registrar, module service registry, theme renderers, filters, and the
   current contract tests.
3. Inspect at least two existing native modules with similar public, ACP, AJAX,
   configuration, database, and rendering behavior.
4. Inspect every relevant emulator definition before writing a realm query.
5. Check the working tree and preserve unrelated or user-owned changes.
6. State the files you expect to add or change and identify any architectural
   decision that the existing API cannot safely support.

Do not invent a framework API, table, emulator column, route convention,
language helper, asset rule, migration lifecycle, or compatibility guarantee.
If the repository does not currently provide a required lifecycle, stop and
explain the exact missing contract before implementing a workaround.

## Non-negotiable architecture rules

- Implement only native CodeIgniter 4 code. Do not add CodeIgniter 3, legacy
  loaders, legacy controllers, compatibility shims, or a legacy directory.
- Use PHP 8.2 or newer, PSR-12, `declare(strict_types=1);`, typed properties,
  parameter types, and return types.
- Prefer single quotes when either quote style is valid.
- Write negation without a space after `!`, for example `if (!$value)`.
- The module directory and manifest slug are lowercase. Directory and filename
  case must work unchanged on Linux and Windows.
- The module root is the namespace root; do not add an unnecessary `src/`
  directory.
- Use namespace `Modules\\<StudlyModuleName>` derived from the slug.
- Keep the module self-contained. Do not add module-specific factories, service
  methods, or routes to central application files.
- Controllers coordinate HTTP behavior; infrastructure classes access storage
  and external systems; Smarty templates only present data.
- Use small, explicit classes and readable formatting. Do not compress PHP,
  JSON, Smarty, CSS, or JavaScript onto one line.

## Manifest and ACL rules

- Create `manifest.json` with translated language keys for `name` and
  `description`.
- The manifest may contain metadata, permission definitions, and optional ACP
  navigation metadata.
- Declare every real cross-module dependency in the optional `requires` object.
  Map its lowercase slug to `*`, an exact version, or comma-separated
  `version_compare()` constraints. Do not declare a dependency merely because
  another module offers a similar implementation.
- Declare supported FusionGEN, PHP, and CodeIgniter versions in the optional
  `platform` object. Use explicit lower and upper bounds when compatibility is
  not open-ended; uploads and activation fail before module code runs.
- Never put runtime configuration, secrets, credentials, namespaces, route
  providers, service providers, database settings, or activation state in the
  manifest.
- Define each permission with a boolean `default` and translated `description`.
- Permission names must follow the current validator exactly.
- Never define roles in a manifest. Runtime grants are assigned directly to
  groups, and accounts receive permissions only through group memberships.
- Every endpoint performs the exact server-side authorization required for the
  operation. A hidden button is not an authorization control.
- An account with no ACP permission must not see the ACP PIN page; preserve the
  shared not-found behavior.

## Routing and controller rules

- Use `AutoRouteController` only for deliberately public convention endpoints.
- The registrar rejects administrative controllers from convention routing.
  ACP endpoints always require explicit module routes and exact permissions.
- Name convention methods `getIndex`, `getSomething`, `postSomething`,
  `putSomething`, `patchSomething`, or `deleteSomething` according to the real
  HTTP verb.
- Keep helper methods private so they cannot become routable.
- Use module-local `Config/Routes.php` only for named routes, ACP pages, path
  parameters, aliases, callbacks, webhooks, or special filters.
- Never edit the central route file for an ordinary module.
- Administrative controller names end in `AdminController`, use
  `AdminPageRenderer`, and have explicit `auth` and module permission filters.
  The global admin-area filter applies the personal ACP PIN automatically.
- Throw CI4 `PageNotFoundException` for an unknown page or entity. Do not render
  a blank page and do not create module-specific 404 markup.
- Protected pages use the shared login-required response instead of pretending
  an authenticated-only page does not exist, except where ACP permission
  concealment intentionally requires the shared not-found behavior.

## Configuration, services, and events

- Put operator-editable settings in purpose-specific files under `Config/`.
- Ship distributable defaults as `<Name>.php.dist` and keep active local values
  in `<Name>.php` where the current module convention requires it.
- Declare safely ACP-editable fields in `Config/Configuration.php`, using only
  field types supported by `ModuleConfigurationManager`.
- Use `localized_string` for short operator-authored text that needs one value
  per supported CMS locale. It is rendered as language tabs automatically.
- Use `choice` plus a `choice_provider` implementing
  `ModuleConfigurationChoiceProvider` instead of a free-text field when only a
  fixed or discoverable set of values is valid. Translate every option label.
- Use `decimal` for finite coordinates, `currency_code` for three-letter ISO
  codes, and `console_command` for fixed lowercase remote-console command
  prefixes. Never store dynamic command arguments in module configuration.
- Use `integer_map` for bounded numeric `key:value` pairs,
  `numeric_identifier` for digit-only external IDs, and `trusted_https_url`
  with an explicit `allowed_hosts` list for operator-controlled links.
- Declare `min` and `max` bounds. The ACP generates translated constraint hints
  from this metadata. Add an optional translated `help` language key when an
  operator needs context about a setting's effect, unit or security consequences.
- Updates may change `.dist` files but must preserve active configuration and
  credentials.
- Never commit live credentials or private keys.
- Mark credential changes and other sensitive mutation routes with the shared
  `totpstepup:<safe-form-path>` filter. Forms send `totp_code`; AJAX clients may
  alternatively send `X-FusionGEN-TOTP` and must handle `totp_required` errors.
- Register optional module services in `Config/Services.php` and resolve them
  with `module_service('<slug>', '<service>')`.
- Respect the `$getShared` argument. Do not add each module service to
  `app/Config/Services.php`.
- A payment gateway module uses the slug `donate_<gateway>` and exposes
  `Config\\Services::paymentGateway()` returning `PaymentGateway`. FusionGEN
  discovers enabled gateway modules automatically; never edit the Donate
  registry or central services. Put provider credentials in that module's
  `Config/` files and add routes only for provider callbacks or webhooks.
- Use optional `Config/Events.php` only for bounded event listeners. Do not run
  schema changes or expensive work on every request.
- Registration integrations may subscribe to
  `fusiongen.registration.pageOpened` and `fusiongen.account.created`. Type the
  callback argument as the corresponding immutable Register module event
  object. Account-created handlers must be idempotent and must never expect a
  password, hash, email address, activation token or client IP in the payload.
- Queue outgoing mail with
  `service('queuedMailDispatcher')->enqueue(new EmailMessage(...))`. Never call
  the synchronous `fusionMailDispatcher` from a controller or page request,
  and never build a separate module-specific mail queue or cron requirement.

## Validation and HTTP security

- Always use CodeIgniter 4 `validateData()` for request validation.
- Normalize a fixed input map before validation. Never mass-assign all request
  data.
- Add type, format, allow-list, minimum, maximum, and length rules appropriate
  to every field.
- Treat browser and JavaScript validation only as user experience. Repeat every
  rule on the server.
- Preserve CI4 CSRF protection for every browser mutation and return refreshed
  CSRF data when the existing AJAX contract expects it.
- Use correct status codes and a stable JSON object shape.
- Do not send exception messages, SQL, filesystem paths, credentials, upstream
  bodies, or stack traces to users.
- Add rate limiting to authentication, recovery, verification, reward, costly
  search, or abuse-prone endpoints where applicable.
- Validate redirects as local safe paths. Validate external URLs by scheme,
  hostname/IP policy, destination, timeout, and response size to prevent SSRF.
- Prevent SQL injection, XSS, stored XSS, CSRF, SSRF, LFI, RFI, path traversal,
  unsafe deserialization, archive extraction attacks, file upload attacks,
  webhook forgery, replay, and race conditions.

## Database, multi-realm, and emulator rules

- Use CI4 Query Builder or bound parameters. Never concatenate request values
  into SQL.
- The CMS, auth, characters, and world databases are separate boundaries and
  may use different hosts and credentials.
- Resolve the selected realm from `RealmRegistry`; never assume realm 1 unless
  the product requirement explicitly says so.
- Resolve tables, columns, password behavior, TOTP fields, and queries from the
  selected emulator definition.
- Every core has a distinct schema. Never introduce a universal emulator schema
  or a guessed fallback column.
- For a general record reader, select all available fields and safely map keys
  that exist. For optimized aggregates, use explicit emulator-defined fields.
- Use short connection timeouts for optional realm data and return an
  unavailable state without breaking unrelated content.
- Preserve the game client's core-specific password limit. Use 16 characters
  when no reliable emulator-specific source proves a different supported limit.
- Put module-owned CMS schema changes in timestamped native CI4 migrations
  under `Database/Migrations`. FusionGEN discovers and applies them during
  activation without a manifest switch or central registration.
- Every `up()` must tolerate retry after interrupted MySQL DDL, and every
  migration needs a deliberate `down()` for explicit module-data uninstall.
- Do not override a migration constructor and do not set `$DBGroup`; FusionGEN
  pins module migrations to the CMS `default` database group.
- Never modify emulator-owned authentication, character, or world schemas from
  a module migration. Never remove or rename a released migration file.

## Smarty and theme rules

- Use Smarty for every HTML view.
- Render a module fragment first, then wrap it with `ThemePageRenderer` or
  `AdminPageRenderer`.
- Preserve the module view data contract so a theme can override the module
  template.
- Do not query databases, inspect raw request input, or perform permission checks
  in Smarty.
- Escape untrusted output. Do not use `nofilter` to bypass escaping.
- Rich HTML must pass through the established CMS sanitizer and be carried by
  the established trusted render type.
- For ACP rich-text fields, opt into the central FusionEditor with
  `AdminPageRenderer::render(..., fusionEditor: true)` and add
  `data-fusion-editor` to the textarea. Do not bundle another editor, load a CDN,
  or bypass `cmsHtmlSanitizer`.
- Keep the common `pageheader` and `pagebody` module layout behavior.

## Assets and AJAX

- Put source assets under `Assets/css`, `Assets/js`, or `Assets/images`.
- Use `css/style.css` or `css/<slug>.css` for conventional public styling.
- Use `css/admin.css` and `js/admin.js` for ACP-specific assets.
- A controller may pass one asset path or an array of module-relative paths to
  the page renderer.
- Never reference generated files under `public/assets/modules` as source and
  never remove those paths from the publishing flow merely because Git ignores
  them.
- Supply endpoint URLs and translated text from PHP. Do not hardcode the site
  base URL in JavaScript.
- Use same-origin requests, appropriate `Accept` headers, credentials policy,
  abort/timeout behavior, and non-2xx handling.
- Update the DOM with `textContent`, `replaceChildren`, and explicitly created
  nodes. Do not place untrusted strings in `innerHTML`.
- Keep independent AJAX widgets independent so one offline realm or failed
  request does not block the rest of the page.

## Localization rules

- No user-facing text may be hardcoded in PHP, Smarty, or JavaScript.
- Module-specific phrases live in `Language/{en,fr,es,ro,de}/<File>.php`.
- Global phrases live in `app/Language/{en,fr,es,ro,de}` only when they are truly
  shared by the application.
- Language files use `$lang = [];`, individual `$lang['key'] = 'value';`
  assignments, and `return $lang;`.
- Provide the same keys in English, French, Spanish, Romanian, and German.
- German always uses informal `du`, never formal `Sie`.
- Use `%s` placeholders when runtime substitution is required and preserve all
  placeholders in every translation.
- PHP may call `lang('File.key')`; Smarty may call
  `{lang('key', 'file')}`; JavaScript phrases are explicitly registered with
  `clientLang()`.
- Store operator-authored multilingual titles, descriptions, and content as one
  locale-keyed JSON object, not separate language columns.
- ACP multilingual inputs use language tabs with a visible locale heading and
  activate the correct tab when a hidden required field fails validation.

## Performance and reliability

- Cache structured data rather than rendered HTML.
- Include realm, locale, account scope, permission scope, and other relevant
  boundaries in cache keys.
- Define cache invalidation at the same time as the cache.
- Avoid N+1 queries and repeated discovery or remote calls.
- Bound pagination, query result sizes, input sizes, upload sizes, decompressed
  archive sizes, retries, and timeouts.
- Verify payments and point/reward mutations inside transactions. Use row locks,
  named locks, unique constraints, or idempotency keys to prevent duplicate
  concurrent awards.
- Request-based background work must use scheduling and locking and must not
  delay or expose output to visitors.

## Required deliverables

Implement a complete module, not a scaffold with TODO placeholders. Include:

- valid `manifest.json`;
- all required controllers and infrastructure/services;
- module-local routes, services, events, and configuration only when needed;
- Smarty views and theme-compatible data contracts;
- CSS and JavaScript needed for complete public and ACP presentation;
- matching language keys in `en`, `fr`, `es`, `ro`, and `de`;
- CI4 server-side validation;
- secure error and unavailable states;
- contract tests covering discovery, manifest permissions, routes, services,
  validation, authorization, Smarty, localization parity, assets, AJAX, and
  module-specific behavior;
- documentation of configuration, permissions, endpoints, compatibility, and
  known unsupported emulator operations.

## Final verification and report

Before declaring completion:

1. lint every changed PHP file;
2. validate every changed JSON file;
3. run `node --check` for changed JavaScript;
4. run module-specific tests;
5. run the complete test suite;
6. run `git diff --check`;
7. inspect the final diff for secrets, hardcoded URLs, untranslated text,
   unsupported emulator assumptions, missing authorization, and unrelated
   changes.

Report:

- exactly what changed;
- routes and permissions added;
- configuration and language files added;
- security and performance decisions;
- tests run and their result;
- environment limitations or architectural prerequisites;
- the next logical module-development step.

Do not claim a test was run when it was not. Do not claim completion while any
required module path remains a placeholder or known fatal error.

---
