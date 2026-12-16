# Theme localization

Enabled themes may provide CI4 language files without a CI3 language loader.

```text
themes/<theme-slug>/
└── Language/
    ├── en/<ThemeSlug>.php
    ├── fr/<ThemeSlug>.php
    ├── es/<ThemeSlug>.php
    └── ro/<ThemeSlug>.php
```

`<ThemeSlug>` is the theme directory slug converted to PascalCase. For example,
`my-theme` uses `MyTheme.php` and the CI4 language file key is `MyTheme`.

```php
// themes/my-theme/Language/en/MyTheme.php
return [
    'menuHome' => 'Home',
];
```

The language files of every enabled theme are registered during CI4 bootstrap.
They are therefore available from all normal application code:

```php
lang('MyTheme.menuHome');
clientLang('menuHome', 'my-theme');
```

Theme Smarty templates use the existing compatibility form:

```smarty
{lang('menuHome', 'my-theme')}
```

Do not put theme phrases in `app/Language` and do not use a CI3 language helper.
Keep visible text belonging to a theme in that theme's own `Language/<locale>/` files.
