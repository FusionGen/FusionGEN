# Native Sideboxes

The existing `sideboxes` table remains the operator-owned layout contract. Its `type`, `displayName`, `order` and optional visibility permission are not moved to writable files or module manifests.

A native provider is automatic: a row with `type = "toppvp"` resolves only the enabled package `modules/sidebox_toppvp/Sidebox.php`, whose class is `Modules\SideboxToppvp\Sidebox` and implements `FusionGen\Sideboxes\SideboxProvider`. No route, controller, manifest provider name or filesystem include is required.

`service('sideboxRenderer')->render($locale)` returns ordered `RenderedSidebox` objects. A native theme layout receives this list from its page renderer and emits a provider body solely with `{sidebox_content item=$sidebox}`. The Smarty helper accepts only `RenderedSidebox`; ordinary variables remain HTML-escaped.

The per-placement visibility switch remains in the ACL. Public placements have no `sideboxes.permission`; restricted placements use a dynamic permission in the `sidebox` namespace. The final group-only migration preserves the effective legacy assignments as direct group grants before removing the obsolete ACL graph.

Provider configuration remains in its own `modules/<slug>/Config/*.php` file. `sidebox_toppvp` keeps its `pvp_realms` integer array in `Config/TopPvp.php`; the admin declarative editor exposes the scalar player limit and preserves the array when writing the same file.
