# Automatic asset system

## Publication boundary

Package source stays outside the webroot. Native asset services publish only
validated files from package `Assets/` directories into `public/assets/`.
Templates use generated asset URLs, not source-directory URLs.

## Source layout and URL API

Native packages use this layout:

```text
modules/news/Assets/css/news.css
themes/default/Assets/images/logo.svg
```

The only public copies are respectively `public/assets/modules/news/css/news.css` and `public/assets/themes/default/images/logo.svg`. Package identifiers use a canonical lowercase slug. Application code calls `module_asset('news', 'css/news.css')` and `theme_asset('default', 'images/logo.svg')`; helpers validate the identifier/path, ensure the package is active, ask the synchronizer for freshness and return a URL with a deterministic version query value.

## Registry

Use a CMS database table as durable cross-request state, with an in-memory/CI4 cache entry for production request fast paths. A file-only registry is less suitable on multi-process/shared-hosting deployments because it lacks queryability, migrations and coordinated lifecycle history.

Native lifecycle tables:

* `fg_package_installations` records package identity and lifecycle state.
* `fg_asset_registry` records published paths, content identity, and versions.

The corresponding CI4 migrations define the exact columns and constraints;
do not create a second registry in theme code or editable manifests.

The filesystem remains authoritative. Registry rows only avoid unnecessary copying and allow targeted cleanup.

## Native module activation

Copied modules are discovered with `php spark modules:reconcile` and activated with `php spark modules:enable <slug>`. Enabling records the database state and synchronizes the module `Assets/` directory in the same operation; users do not run an asset-publish command. `php spark modules:disable <slug>` disables routes and removes only registry-owned public assets. The authenticated ACP uses these same lifecycle services; it does not write an `enabled` flag into a manifest.

## Synchronisation algorithm

1. Acquire a short exclusive lock per package in `writable/locks/assets/` (for example `flock`; bounded retry).
2. Resolve the source and destination with canonical paths. Reject paths escaping `Assets/`, symlinks resolving outside it, dot-files according to policy, and executable/server-side extensions (at minimum `.php`, `.phtml`, `.phar`, `.cgi`, `.pl`, `.sh`, `.env`; use an allowlist where practical).
3. Enumerate only the affected package. Compare `mtime` and size to its registry row; calculate SHA-256 only when those differ or confidence is required. Unchanged files are not copied.
4. Copy a changed source to a uniquely named temporary file in the destination directory, flush/close it, then atomically rename it into place. Update its registry row transactionally after the rename.
5. Compare registry paths to the observed valid source set. Delete only registry-owned orphan public files under the canonical package destination, then remove their rows.
6. Release the lock and invalidate the package's cached availability/version map.

New, changed and deleted files are therefore discovered with no manifest asset list and no user publish action. Deactivating a package removes its public copies/marks rows inactive without touching source. Enabling synchronises it again.

## Trigger and performance policy

* Activation/deactivation/theme change always runs targeted synchronisation.
* Development: package assets are checked at request entry or asset URL generation using a cheap directory fingerprint/mtime plus targeted scan; a refresh observes changes.
* Production: use a cached package fingerprint and registry. At most one bounded freshness check per package after a configurable interval; sync only a changed package. Admin package listing/activation provides another reconciliation point.
* `php spark assets:sync` may reconcile all packages for deployment/support, but application correctness never depends on it, a cron job or symlinks.

## Orphan and cleanup policy

If a module/theme directory disappears, discovery marks it `orphaned` and removes only its generated public assets/asset rows. Group permissions, memberships, installed data and historical records are retained and shown in admin as an orphaned package. An explicit, permission-protected uninstall action with confirmation, backup/export notice and audit log can later remove the package's owned database data. This protects against accidental FTP deletion.

The CI4 `ModuleManager` owns this lifecycle for modules: `reconcile()` discovers packages and detects orphans; `enable()` synchronizes assets before marking a package enabled; `disable()` removes only generated public assets. It never derives state from an editable manifest field or executes package PHP during discovery.

## Security and caching

No public path is accepted directly from HTTP input. Copy only regular files with validated relative paths, disallow unsafe extensions regardless of MIME, and use `is_link`/resolved-path checks. The public server must deny script execution in generated assets as defense in depth. The version is the first 12 hex characters of SHA-256 (or equivalent content identity), so changed CSS/JS gets a new URL and immutable cache headers are safe.

`cache_enabled` controls only the isolated, versioned `FusionGenDataCache` namespace used for CMS, realm and module read models. It never disables sessions, Smarty compilation, login protection, callback DNS checks, remote API throttles or background-task coordination. Invalidating that namespace rotates its generation instead of clearing unrelated CI4 cache entries.

When CDN delivery is enabled, `AssetUrlGenerator` changes only the origin of published registry assets. Site links, forms, AJAX endpoints and unpublished filesystem paths remain on the application origin. The CDN base must be a public HTTPS domain without credentials, query parameters, fragments, non-standard ports or traversal segments; the operator must make the generated `/assets/...` tree available below that CDN prefix.
