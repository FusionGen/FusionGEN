# Common problems

## A page has no CSS or JavaScript

Module source assets belong under `modules/<slug>/Assets/`. Published files
under `public/assets/modules/` are generated and may be ignored by Git. Enable or
resynchronize the module so FusionGEN safely republishes them. Do not edit the
published copy.

Public pages automatically load `Assets/css/style.css` or
`Assets/css/<slug>.css` when present. Additional CSS and JavaScript paths must be
passed to the theme renderer. ACP pages automatically look for `css/admin.css`
and `js/admin.js`.

## It works on Windows but not Linux

Check the exact case of `modules`, `themes`, namespaces, directories, templates,
and asset names. Linux filesystems are normally case-sensitive. Never rely on a
case-insensitive lookup.

## A realm feature fails on one emulator

Confirm the realm points to the correct emulator definition. Do not add a
supposedly universal fallback column. Inspect that emulator's table, column, and
query definitions and update only the affected core mapping.

## An offline realm delays the page

Remote database and console checks need explicit short connection timeouts.
Optional realm data should fail independently and return an unavailable state
instead of blocking the whole page.

## A language phrase is printed as a key

Confirm the module has the same language file and key in `en`, `fr`, `es`, `ro`,
and `de`. Module phrases use `lang('File.key')` in PHP and `{lang('key', 'file')}`
in Smarty. Client-side code receives only phrases explicitly registered through
`clientLang()`.

## Installation finishes without a lock

Read the server log for the first finalization error. Invalid manifests, unsafe
asset types, unwritable paths, and module boot errors keep the installer
unlocked by design. Fix the cause and run the final step again.
