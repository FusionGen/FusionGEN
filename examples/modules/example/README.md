# Example module

This is a complete copyable reference module. It is stored below `examples/` so
FusionGEN cannot discover or enable it accidentally.

## Try it locally

1. Copy this `example` directory to `modules/example`.
2. Reconcile modules in the ACP.
3. Enable **Example module**.
4. Grant `example.manage` to a test administration group if ACP access is needed.
5. Open `/example` for the public page and `/example/admin` for its ACP page.

Do not use a production site to test module development.

## Demonstrated contracts

- lowercase module root and automatically derived `Modules\Example` namespace;
- manifest language keys, platform requirements, permissions, and ACP navigation;
- public `AutoRouteController` endpoints:
  - `GET /example`;
  - `GET /example/status`;
  - `POST /example/submit`;
- module-local named ACP routes in `Config/Routes.php`;
- automatic ACP PIN recognition through the `ExampleAdminController` suffix;
- module-local shared service through `Config/Services.php`;
- `.dist` and active config files plus translated help metadata in `Config/Configuration.php`;
- a retry-safe module-owned CI4 migration in `Database/Migrations`;
- CI4 validation for HTML and AJAX submissions;
- stable JSON responses and refreshed CSRF metadata;
- Smarty public and ACP views;
- conventional public CSS, explicit JavaScript, and automatic ACP assets;
- matching English, French, Spanish, Romanian, and German language keys;
- German informal wording;
- no hidden schema changes during upload or ordinary page requests.

`Config/Routes.php` is optional for ordinary public convention endpoints. This
example needs it only because it demonstrates a named ACP route with a separate
`example.manage` permission. A public-only module using `AutoRouteController`
can omit the file.

## Migration lifecycle

Enabling the example applies its pending migration and creates
`fg_example_entries` in the CMS database. Disabling it preserves that table and
its data. The separately confirmed module-data uninstall runs `down()` and
removes the table. Uploading the ZIP never executes the migration.

The example uses the inherited CI4 migration constructor and the CMS `default`
database group. Its `up()` and `down()` methods tolerate retries because MySQL
DDL is not universally transactional.

## Development exercise

Duplicate the module under a new lowercase slug and change the namespace,
language filename, language keys, routes, service identifiers, manifest, and
tests. Do not copy active credentials or operator-owned configuration.
