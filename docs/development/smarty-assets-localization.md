# Smarty, assets, and localization

## Smarty views

Controllers pass structured values into templates. Templates do not query a
database, read request input, or perform authorization.

Smarty escapes normal values in the established template context. Raw HTML is
allowed only when the controller passes a dedicated sanitized or trusted render
object. Never add `nofilter` to bypass an escaping problem.

Public module views belong in `Views/`. A theme may override the standard
template through its module override directory. Keep the data contract stable so
both templates receive the same fields.

## Public page assets

Source assets live under `Assets/`. The theme renderer automatically includes
`css/style.css` and `css/<module-slug>.css` when present. Pass additional module
paths explicitly:

```php
return $this->theme->render(
    $content,
    $title,
    $this->request->getLocale(),
    styles: ['css/editor.css', 'css/preview.css'],
    scripts: ['js/example.js', 'js/preview.js'],
);
```

Paths are module-relative, must have the correct type, and are validated before
publication. Never accept an asset path from request input.

ACP pages automatically load `Assets/css/admin.css` and
`Assets/js/admin.js` when they exist.

JavaScript must use same-origin URLs supplied by PHP, preserve CSRF tokens on
mutations, handle non-2xx responses, and update the DOM with `textContent` and
node creation. Do not inject untrusted strings with `innerHTML`.

## Sideboxes

Sideboxes are independent modules. The theme renders their wrapper, title, and
module-provided shell through `Views/parts/sideboxes.tpl`. A dynamic sidebox
loads its own content through its own controller and `Assets/js/sidebox.js`.
Do not add a global sidebox endpoint or assign sideboxes to a page module.

Each theme selects the pages that display sideboxes in `Config/Theme.php`:

```php
return [
    'sidebox_modules' => ['news', 'page'],
];
```

Use `'*'` when the theme intentionally displays sideboxes on every public
module. If the file is absent, the renderer retains the `news` default.

## Language resources

Every module-specific phrase belongs in:

```text
Language/en/Example.php
Language/fr/Example.php
Language/es/Example.php
Language/ro/Example.php
Language/de/Example.php
```

Files use the assign-and-return style:

```php
$lang = [];
$lang['greeting'] = 'Hello %s';

return $lang;
```

This supports arrays, `%s` placeholders, and simple maintenance. Resolve phrases
with `lang('Example.greeting')` in PHP and `{lang('greeting', 'example')}` in
Smarty when the template needs direct lookup. Prefer passing a `text` map from
the controller for explicit template contracts.

Use `clientLang('key', 'Example')` only for phrases required by JavaScript.
Hardcoded user-facing text is not allowed in PHP, Smarty, or JavaScript.

German translations always use the informal `du` form.

## Localized content

Operator content such as titles and descriptions is stored as one JSON object
keyed by locale, not one database column per language. ACP forms display locale
inputs in language tabs. Required fields in inactive tabs must become visible
when browser validation fails.

Keep a deterministic fallback order, normally requested locale, configured
default locale, English, and then the first non-empty translation.
