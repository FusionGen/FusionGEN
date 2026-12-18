# Theme and template system

## Account menu links

A theme may declare `account_menu_links` in `Config/Theme.php`. Each entry
provides a `module`, a translated `label` key, an optional module-relative
`permission` (default `view`), and an optional internal `path` (defaulting to
the module slug). For example:

```php
'account_menu_links' => [
    ['module' => 'gm', 'permission' => 'view', 'label' => 'Theme.moderation'],
    ['module' => 'admin', 'permission' => 'view_dashboard', 'label' => 'Theme.administration'],
],
```

Templates receive `accountMenuLinks` containing translated-key labels and
subdirectory-safe URLs only for enabled modules and granted permissions.
Render the list inside the signed-in user section. Existing route permission
filters remain authoritative; hiding a link does not replace authorization.

## Native rendering

* `themes/<Theme>/manifest.json`, `Views/` and `Assets/` replace the CI3 layout. Only `Assets/` may be published.
* `ThemeManager` discovers and validates immutable package metadata. Theme activation is stored in the package registry, not by rewriting PHP configuration. The optional manifest `area` is `frontend` by default and may be `admin`; exactly one theme per area remains active.
* `ThemePageRenderer` supplies the public layout and view data. `SmartyRenderer` resolves module-view overrides. Neither exposes the service container or framework instances to templates.
* Smarty is the supported template engine, with compile/cache folders in `writable/` and only reviewed functions/modifiers registered. There is no CI3 template runtime.
* Use `theme_asset($theme, $relativePath)` and `module_asset($module, $relativePath)` helpers (or injected `AssetUrlGenerator`), never source filesystem paths or `application/` URLs.

## Theme isolation contract

Themes may override presentation templates and supply theme assets and supported declarative configuration. They may not contain controllers, models, routes, migrations, arbitrary runtime plugins, or change a module's business logic. A module declares named view slots/data contracts; a theme can override a view only at those contracts. A missing override falls back to the module/default view predictably. See the [configuration guide](../development/configuration-services-events.md) for configuration boundaries.

The CI4 `ThemeManager` has the same explicit lifecycle as modules: discovery, enable, disable and orphan reconciliation all use the database registry. Enabling synchronizes `themes/<slug>/Assets`; disabling or a deleted theme removes only its generated `public/assets/themes/<slug>/` files and registry rows. Enabling a frontend theme disables only the previous frontend theme, while the selected administration theme remains active, and vice versa.

The old Admin presentation is a dedicated native package at `themes/admin`. Its compiled production CSS, skin and branding assets are retained, while CI3 template calls, inline scripts, remote CDN dependencies, source Sass and npm build trees are excluded. `AdminPageRenderer` renders the package layout and discovers module-specific admin CSS/JavaScript by convention. The installer activates `default` for the frontend and `admin` for administration. Existing installations activate the bundled Admin theme safely on the first authenticated Admin request. Sideboxes become registered renderable components, not directly required controller files.

## Native module view overrides

The CI3 override convention remains available without a legacy runtime. A theme overrides a public module template by
providing the same relative template name here:

```text
themes/<theme>/modules/<module>/<template>.tpl
```

For example, `themes/default/modules/news/index.tpl` replaces `modules/news/Views/index.tpl` while the default theme
is enabled. No manifest entry, route, service registration or controller change is required. If the override is absent,
the module template is used automatically. Includes inside an override search the theme directory first and then the
module's standard `Views` directory, so a theme may override only the files it needs.

Resolution is limited to enabled themes and native module `Views` directories. Application, installer, email and module
administration templates cannot be replaced by a public theme. Paths are canonicalized and constrained to the selected
theme override directory before Smarty receives them.

## Automatic module styles

Public module controllers are detected from their `Modules\\<Module>\\Controllers` namespace. A module can add its
theme-independent styles as `modules/<module>/Assets/css/style.css` and/or
`modules/<module>/Assets/css/<module>.css`. The enabled theme can add or override presentation rules through
`themes/<theme>/Assets/css/modules/<module>.css`. No manifest field, service entry, route or controller argument is
required.

The page renderer resolves all matching files through the asset registry in batches. Newly deployed files of an enabled
package are synchronized once when first requested; later requests use the published versioned URL directly. The load
order is the main theme stylesheet, explicit controller styles, module styles and finally the active theme's module
style, so the theme remains in control of presentation.

A controller may select one file or several files for only the current response. Paths are relative to the module's
`Assets/` directory:

```php
$content = $this->smarty->render($views, 'dashboard.tpl', $data);

return $this->theme->render(
    $content,
    'GM Panel',
    $this->request->getLocale(),
    styles: ['css/gm.css', 'css/dashboard.css'],
    scripts: ['js/gm.js', 'js/dashboard.js'],
);
```

A single string such as `styles: 'css/gm.css'` or `scripts: 'js/gm.js'` is also accepted. JavaScript is emitted in the
document head with `defer`; CSS is emitted after the main theme stylesheet. Only existing `.css` files from `css/` and
`.js` files from `js/` of the current enabled module are accepted. Traversal paths, remote URLs, symlinks, wrong file
types and more than 32 files per type are rejected.

## Presentation verification

Check header, footer, menus, slider, modals, sideboxes, forms, asset inclusion,
and AJAX partial responses when changing a theme. Keep theme-specific changes
in its module overrides and verify the standard module still works with the
default theme. Smarty may resolve templates only within its allowed view roots.
