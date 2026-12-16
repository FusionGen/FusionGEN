# Native module routing

## Explicit route providers

A package can supply `Config/Routes.php` with a
`Modules\<StudlySlug>\Config\Routes` implementation of `ModuleRouteProvider`.
No duplicated namespace or route-provider entry is required in its manifest.
Routes use CI4 HTTP methods, placeholders, filters, and named routes.

`ModuleRouteRegistrar` registers providers for enabled packages and the
protected `admin` and `errors` recovery packages. `ModuleAutoloader` registers
the corresponding fixed `modules/<slug>/` namespace root. Module and route-file
symlinks are rejected; an HTTP parameter cannot select an arbitrary source file.

## Optional convention routes

A route provider is not required for every module. Controllers may opt in
through `AutoRouteController` under the constrained native convention-routing
contract. This is not CI3/MX automatic controller dispatch. See
[module development](../development/module-development.md) for the interface,
method, permission, and route examples.

The package's `Config/Routes.php` and opt-in controllers are the authoritative
route inventory. Inspect those files or the CI4 route listing when changing a
URL; a historical CI3 route table is not a native API specification.

## URL and authorization contracts

- Treat public URLs and controller class names independently. Preserve stable
  paths when renaming implementation classes; document intentional redirects.
- Preserve form actions, AJAX response shapes, SEO slugs, and meaningful HTTP
  status codes, except when an unsafe old behavior needs an explicit change.
- State changes use protected mutation methods, not GET links. Authentication,
  permissions, CSRF, ownership, and realm checks remain server-side.
- Administration and GM routes retain the corresponding PIN/access filters.
- External vote and payment callbacks need provider authentication, bounded
  input, rate limits, and idempotency. A CSRF exemption is narrow and explicit,
  never a reason to bypass provider verification.
- Missing or disabled optional packages hide their navigation links through
  the runtime module-availability service. Hiding a link does not authorize or
  disable the underlying endpoint.

The native error module renders through the active frontend theme while
preserving the actual error status. It and `admin` remain recoverable even
when other packages are disabled.
