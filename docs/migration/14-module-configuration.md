# Native module configuration

Operator-owned module settings remain inside the module package, under one or
more `Config/*.php` files. Each configuration file is a pure PHP data file that
returns an array; it is not a CI3 `$config[...]` file and it is never loaded by
the CI3 loader.

    <?php

    return [
        'limit' => 10,
    ];

The module manifest never contains configuration. A module that exposes some of
its settings in the native admin UI declares that allowlist in
`Config/Configuration.php`. `file` is optional and defaults to
`Config/Settings.php`; it allows a module such as UCP to retain separate files
for settings and links.

    <?php

    return [
        'limit' => [
            'file' => 'Config/Settings.php',
            'type' => 'integer',
            'label' => 'Store.limit',
            'help' => 'Store.limitHelp',
            'min' => 1,
            'max' => 100,
        ],
    ];

The admin UI validates values with CI4 form validation and the native manager
verifies the Config allowlist, confines paths to the module root, rejects
symlinks and atomically rewrites only the declared `Config/*.php` files. Other
array keys in those files are preserved. Configuration values are not stored in
the database; the database remains the source for ACL assignments and realms.
Credentials can remain in their dedicated operator-owned Config files without
being exposed in `Config/Configuration.php` or the admin form.

Supported field types are `string`, `localized_string`, `integer`, `boolean`,
`integer_list`, `integer_map`, `choice`, `decimal`, `currency_code`,
`console_command`, `numeric_identifier`, and `trusted_https_url`. A
`localized_string` stores one value for every configured CMS locale and is
rendered as language tabs in the ACP. It is intended for short
operator-authored text that belongs in a module configuration file.

Every field receives an automatically localized format hint derived from its
structured type and bounds. `help` is an optional language key rendered before
that hint. Use it for a short, operator-facing explanation of effects, units or
security implications; never place hardcoded UI text or secrets in the metadata
file. String fields default to a maximum of 1,000 characters when no lower
limit is declared by the module.
`integer_list` is entered as comma-separated integers in the admin UI and is
written back as a deduplicated PHP array. Optional `min` and `max` bounds apply
to every list entry, or to the UTF-8 character length of `string` and
`localized_string` values. This is intended for settings such as an ordered
list of realm IDs while the realm records themselves remain in the database.

A `choice` field must declare `choice_provider` as a class implementing
`ModuleConfigurationChoiceProvider`. The provider returns a bounded map of
safe stored values to translated labels. This keeps valid choices in module
code and permits dynamic discovery, such as enabled `donate_*` gateway modules,
without adding gateway knowledge to the Donate module or central services.

Use `decimal` for finite, non-exponential decimal values such as coordinates.
The canonical stored value remains a string so PHP floating-point conversion
does not alter operator input before the consuming service validates it. Use
`currency_code` for an ASCII three-letter ISO code; it is stored uppercase.
Use `console_command` only for a command beginning with a dot and containing
lowercase command words separated by single spaces. Dynamic arguments must be
appended by trusted module code, never stored in configuration.

An `integer_map` stores comma-separated `key:value` pairs. Declare `key_min`,
`key_max`, `min`, and `max`; `required_keys` optionally requires particular
keys. Values are deduplicated and sorted before writing. A
`numeric_identifier` is an optional digit string whose length uses `min` and
`max`. A `trusted_https_url` is optional and requires an `allowed_hosts` list;
credentials, custom ports, queries, fragments, and non-HTTPS URLs are rejected.
