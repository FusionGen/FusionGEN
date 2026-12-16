# Composer and FusionGEN updates

## Version source

The code-owned `fusiongen.json` is the only local version source. It identifies the
installed FusionGEN version, release channel, GitHub repository, required PHP and
CodeIgniter versions, and the expected CMS migration target. Operator-owned config
files never contain application version data.

The upstream is `FusionGen/FusionGEN`, branch `fgen_v3`. Release metadata must
explicitly target this branch (`target_commitish`); releases for other branches
are ignored. A tag published with a commit SHA instead must be published with the
branch target to be eligible. Cached results and ETags are bound to repository,
branch and channel, so changing the source cannot reuse another source's update.
An empty or ineligible release list is shown as no matching published release,
not as "up to date". Branch archives are never used as unsigned update packages.

The stable channel checks published, non-draft, non-prerelease GitHub releases. A
release tag must be `vMAJOR.MINOR.PATCH` and provide exactly these named artifacts:

- `fusiongen-MAJOR.MINOR.PATCH.zip`
- `fusiongen-MAJOR.MINOR.PATCH.manifest.json`
- `fusiongen-MAJOR.MINOR.PATCH.sig`

GitHub's asset SHA-256 digests are mandatory. The installer additionally verifies the
detached RSA-SHA256 signature using the release-owned
`app/FusionGen/Updates/Trust/release-public.pem` trust root before it extracts or replaces any file.
The key must be RSA-3072 or stronger. Until that public key is present, the admin UI
keeps installation disabled while update checks continue to work.

The public RSA-4096 key is shipped with FusionGEN. Site operators never create or
upload keys. The release maintainer stores the encrypted private key and passphrase
only as the GitHub Actions secrets `FUSIONGEN_UPDATE_PRIVATE_KEY` and
`FUSIONGEN_UPDATE_KEY_PASSPHRASE`; the private key is never part of the repository,
package, CMS installation, or workflow artifact.

## Check policy

FusionGEN combines automatic checks with a deliberate manual installation:

- A bounded GitHub API request runs after the visitor response when the PHP SAPI
  supports safe response detachment. Visitors do not wait for or see the check.
- An administrator can request a fresh check from `admin/updates`.
- ETags and `If-None-Match` avoid downloading unchanged release metadata.
- Network errors never affect public page rendering and are retried at a shorter,
  bounded interval.
- Installation is always initiated explicitly by an authorized administrator;
  automatic background work only checks whether a release exists.

## Cross-platform filesystem policy

Before installation, the administrator page checks the actual PHP process user and
every managed path on both Windows and Linux. Missing, unreadable, non-writable,
non-traversable, or symbolic-link paths are listed. On Linux, directory write and
traverse permissions are decisive for atomic replacement; on Windows, existing
managed files must also be writable.

The check is intentionally performed as the web-server process. This makes a wrong
owner or deployment user visible before an update starts instead of failing halfway
through it.

These operator-owned files are protected and must never be replaced:

- `.env`
- `app/Config/connections.php`
- `app/Config/connections.key.php` (private bootstrap key)
- `app/Config/connections.key.php.lock`
- `app/Config/fusion.php`
- `app/Config/mail.php`
- `app/Config/owner-config.php`
- module configuration files declared by `modules/*/Config/Configuration.php`

Their `.dist` templates remain release-owned and may be updated.

## Database migrations

Release packages contain ordinary CI4 migrations; they do not contain ad-hoc SQL
that edits an operator database directly. The signed release manifest declares the
target migration. Installation downloads into `writable/update`, verifies the release,
stages every regular file without using unsafe ZIP extraction, enters maintenance
mode, creates a CMS backup, and writes an on-disk rollback journal. It then replaces
only manifest-listed release files and runs migrations with CI4 migration locking.
The version changes only after the signed `fusiongen.json` is installed.

If file replacement or migration fails, files are restored from the transaction
journal and the CMS database is restored from the verified backup. Configuration,
realm credentials, uploads, and files outside the managed release paths remain
untouched. Download and staging directories are removed after the attempt.

## Composer policy

`composer.json` requires PHP `>=8.2`, CodeIgniter `^4.7`, and Smarty 5. A release
always contains and installs the tested `composer.lock` dependency set. Framework or
dependency updates are made deliberately and tested before the FusionGEN release is
published; production servers do not resolve arbitrary newer dependency versions.

FusionGEN uses public CI4 extension points only: Services, Events, Filters, Routes,
Migrations, Language, and View APIs. Modules remain discoverable packages and must
not require manual edits to the root Composer configuration.

## Publishing a release

Before creating a tag, set the stable version and migration target in
`fusiongen.json`, commit them, and ensure the tracked worktree is clean. Pushing a tag
such as `v3.0.0` starts `.github/workflows/release.yml`. The tag must exactly match the
version in `fusiongen.json`.

The workflow recreates the complete production `vendor` tree from `composer.lock`,
validates the platform requirements, checks dependency advisories, materializes the
private key only inside the signing step and invokes
`tools/build_fusiongen_release.php`. The builder refuses private keys inside the
repository and verifies that the private key matches the embedded public trust root.
It rejects mismatched Composer package metadata and packages only tracked managed
files plus the freshly generated locked `vendor` tree. Generated vendor changes are
the only tracked-path exception because the repository still contains historic
partial vendor files; every other tracked source file must remain clean. Operator module
configuration is signed and included for fresh installations, but marked
`preserve: true`, so an update installs it only when the file does not exist.

The workflow publishes the exact ZIP, manifest, and signature filenames consumed by
the updater. Removed release-owned files can be supplied to the builder through a
reviewed JSON deletion list; protected configuration paths are rejected.
