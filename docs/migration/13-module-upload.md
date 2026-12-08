# Native module upload

The administration route accepts a ZIP archive only after CI4 validates the
uploaded file. The archive must have one module-slug root directory containing
manifest.json. Optional routes live in `Config/Routes.php`; module settings and
their optional admin-editing allowlist live only in the module's `Config`
directory, never in `manifest.json`.

The installer rejects absolute paths, dot and dot-dot path segments, backslash
paths, symbolic links, multiple top-level directories, oversized files, archive
bombs and an existing module slug. It validates manifest.json before moving the
staged module atomically into modules.

Module archives never run bundled SQL. Native database changes belong in CI4
migrations and are applied through a separate, explicit migration workflow.
