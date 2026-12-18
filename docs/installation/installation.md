# Browser installation on shared hosting, Windows and Linux

Existing FusionGEN v2 installations can use the installer's separate
[v2 database import mode](v2-upgrade.md). It migrates only a verified copy in an empty target database.

The standard installation uses your hosting provider's web server and the
browser installer. It requires no SSH, command-line PHP, Git, Composer, or
development server. Windows/IIS and self-managed Linux examples are included
below; shared-hosting users normally configure these settings in their panel.
FusionGEN reads the current request URL; you do not need to hardcode a domain
for the installer.

## 1. Requirements

FusionGEN requires:

- PHP 8.2 or newer;
- MySQL or MariaDB with a dedicated CMS database;
- a web server whose document root can point to `public/`;
- PHP extensions: cURL, Intl, MySQLi, OpenSSL, SOAP, mbstring, JSON, XML, ZIP,
  GMP, and GD.

ZIP is required because FusionGEN installs and validates package archives. GMP
is required by SRP-6 account credentials used by supported emulators. SOAP is
required only by features or realms using a SOAP console, but it remains a
declared application requirement.

Select the PHP version and extensions in the hosting panel. The browser
installer checks the actual web PHP runtime, so shell commands are not needed
to verify it. Ask the provider to enable missing requirements if the panel does
not expose them. Disabled shell/process functions are not a reason to bypass
host restrictions or to abandon the browser installer.

## 2. Obtain FusionGEN

Download a matching official v3 package or the
[v3 source archive](https://github.com/FusionGen/FusionGEN/archive/refs/heads/fgen_v3.zip).
Use the v3 archive explicitly; the repository's default branch or an older
release may contain a different generation of FusionGEN. Extract it locally
or with the hosting file manager and upload the complete tree, including
`vendor/`, `.htaccess`, and `.env.example`.

The Git repository and official release archives contain the complete locked
production dependency tree in `vendor/`. Normal installations therefore do not
require Composer. Composer is only needed by developers who intentionally
change dependencies and by the automated release build. Do not run
`composer update` on a production server.

The installer validates the concrete ZIP, GMP, and QR-code runtime APIs in
addition to checking extension names. This also detects an incomplete or stale
autoload file. If a dependency check fails, replace the complete `vendor/`
directory with the copy shipped by the same FusionGEN version. Never combine
individual dependency files from different versions.

Copy `.env.example` to `.env`. Keep automatic URL detection unless a reverse
proxy or unusual deployment requires a fixed `app.baseURL`.

Use `CI_ENVIRONMENT = development` only on a trusted local computer. Production
uses `CI_ENVIRONMENT = production`. The `.env` file must remain outside the
public document root and must never be committed.

### Shared hosting: upload and browser setup

1. Upload the application to a private application directory using SFTP/FTP or
   the hosting file manager.
2. In the domain/subdomain settings, set its document root to that directory's
   `public/` folder. This is a filesystem setting, not a redirect to `/public`.
3. Enable a valid HTTPS certificate for the domain in the hosting panel before
   entering credentials. Production requests intentionally enforce HTTPS.
4. Select the required PHP version/extensions and copy `.env.example` to `.env`
   in the private application root. Keep production mode enabled.
5. Create the empty CMS database and user in the database panel. Follow the
   database and writable-path guidance below, then open the domain's `/install`
   URL and complete the browser installer.

On **Website settings**, choose the account expansion for new registrations.
The installer suggests the configured realm's expansion. You can change it
before saving; existing authentication accounts are left untouched.

If the provider cannot point the document root to `public/`, ask it to configure
that boundary before installation. Do not solve this by exposing `app/`,
`vendor/`, `.env`, or the private key files, or by removing the root access-denial
rules. The self-managed server examples below are not commands that shared-hosting
customers have to execute.

For optional Git/developer workflows, see
[local development](../development/local-development.md).

## 3. Create the CMS database

Create an empty UTF-8 CMS database and a dedicated database user. Grant that
user the permissions needed to create and update the FusionGEN schema. Do not
reuse the MySQL root account.

Auth, characters, and world database users should have only the operations
required by the enabled features. Their servers and credentials can differ from
each other. FusionGEN does not require all realm databases to run on one host.

Keep these values ready:

- CMS database host, port, database, username, and password;
- auth database connection;
- characters database connection for every realm;
- world database connection for every realm;
- emulator/core used by each realm;
- optional SOAP or RA console details;
- initial owner account and ACP password.

## 4. Writable paths

The repository root must not be generally writable by the web server. Normal
runtime needs write access only where FusionGEN creates state:

```text
writable/
public/assets/modules/
public/assets/themes/
public/uploads/news/
uploads/news/
```

The installer and ACP settings editor also create operator-owned files in
`app/Config/`. Because these writers use an atomic temporary-file-and-rename
operation, the PHP process needs directory write permission while those features
are used.

ACP module ZIP uploads additionally require write access to `modules/`. If
server-side module uploads are not used, keep `modules/` read-only and deploy
modules through the normal release process.

The automatic updater performs a separate writeability preflight. Do not make
the entire repository permanently world-writable to satisfy it.

## 5. Windows web-server setup

### PHP and extensions

Install a current PHP 8.2+ distribution, XAMPP containing a supported PHP
version, or another trusted Windows PHP stack. In the active `php.ini`, enable
the required extensions. Typical extension directives include:

```ini
extension=curl
extension=gd
extension=gmp
extension=intl
extension=mbstring
extension=mysqli
extension=openssl
extension=soap
extension=zip
```

Some PHP builds compile JSON and XML support directly. Use the browser
installer's extension checks rather than adding duplicate directives. Restart
Apache or PHP-FPM after changing `php.ini`.

### Apache on Windows

Set the virtual host document root to the repository's `public` directory:

```apache
<VirtualHost *:80>
    ServerName fusiongen.test
    DocumentRoot "C:/Sites/fusiongen/public"

    <Directory "C:/Sites/fusiongen/public">
        AllowOverride All
        Options FollowSymLinks
        Require all granted
    </Directory>

    ErrorLog "logs/fusiongen-error.log"
    CustomLog "logs/fusiongen-access.log" combined
</VirtualHost>
```

Enable `mod_rewrite`, restart Apache, and map the chosen local development name
to `127.0.0.1` in the Windows hosts file if necessary. Do not configure the
repository root as the document root.

The HTTP example above is suitable for trusted local testing in development
mode only. Public installations require a TLS-enabled virtual host. Do not
disable production HTTPS enforcement to make an HTTP-only server work.

The Windows account running Apache or IIS needs Modify permission on the
writable paths listed above. Grant it only to the real service identity and only
to those paths.

### IIS

Point the IIS site to `public/`, install PHP through FastCGI, and install the IIS
URL Rewrite module. Configure a rule that keeps existing files and directories
unchanged and sends other paths to `index.php`. Deny directory browsing. The IIS
application-pool identity needs Modify permission on the same writable paths.

## 6. Linux installation

Package names vary by distribution and PHP repository. Install PHP 8.2 or newer,
PHP-FPM, the required extensions, and either Apache or Nginx. Verify
the FPM pool uses the PHP version whose extensions you checked.

Assuming the application is deployed to `/var/www/fusiongen`, a secure ownership
model is an operator/deployment user plus the web-server group:

```console
sudo chown -R deploy:www-data /var/www/fusiongen
sudo find /var/www/fusiongen -type d -exec chmod 0750 {} \;
sudo find /var/www/fusiongen -type f -exec chmod 0640 {} \;
sudo chmod 0750 /var/www/fusiongen/public
sudo chmod 0644 /var/www/fusiongen/public/index.php
```

Create runtime paths and grant group write access only where needed:

```console
sudo mkdir -p /var/www/fusiongen/writable
sudo mkdir -p /var/www/fusiongen/public/assets/modules
sudo mkdir -p /var/www/fusiongen/public/assets/themes
sudo mkdir -p /var/www/fusiongen/public/uploads/news
sudo mkdir -p /var/www/fusiongen/uploads/news
sudo chgrp -R www-data /var/www/fusiongen/writable
sudo chgrp -R www-data /var/www/fusiongen/public/assets
sudo chgrp -R www-data /var/www/fusiongen/public/uploads
sudo chgrp -R www-data /var/www/fusiongen/uploads
sudo chmod -R g+rwX,o-rwx /var/www/fusiongen/writable
sudo chmod -R g+rwX,o-rwx /var/www/fusiongen/public/assets
sudo chmod -R g+rwX,o-rwx /var/www/fusiongen/public/uploads
sudo chmod -R g+rwX,o-rwx /var/www/fusiongen/uploads
```

For installation and ACP-editable PHP configuration, give the web-server group
write access to `app/Config/` without making it public or world-writable:

```console
sudo chgrp www-data /var/www/fusiongen/app/Config
sudo chmod 0770 /var/www/fusiongen/app/Config
```

Replace `deploy` and `www-data` with the real deployment user and PHP-FPM group.
Never run `chmod -R 777`.

If ACP module uploads are enabled:

```console
sudo chgrp www-data /var/www/fusiongen/modules
sudo chmod 0770 /var/www/fusiongen/modules
```

Otherwise leave `modules/` read-only for PHP.

### Apache on Linux

Enable `mod_rewrite` and point the site to `public/`:

```apache
<VirtualHost *:80>
    ServerName fusiongen.example
    DocumentRoot /var/www/fusiongen/public

    <Directory /var/www/fusiongen/public>
        AllowOverride All
        Options FollowSymLinks
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/fusiongen-error.log
    CustomLog ${APACHE_LOG_DIR}/fusiongen-access.log combined
</VirtualHost>
```

Enable the site, test the Apache configuration, and reload Apache. Configure TLS
before production use.

### Nginx with PHP-FPM

Use `public/` as the root and replace the PHP-FPM socket with the installed
version:

```nginx
server {
    listen 80;
    server_name fusiongen.example;
    root /var/www/fusiongen/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        try_files $uri =404;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param HTTP_AUTHORIZATION $http_authorization;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }

    location ~ /\. {
        deny all;
    }
}
```

Test the Nginx configuration and reload it. Configure TLS and trusted reverse
proxy headers before production use.

## 7. Complete the browser installer

Open the site's base URL. FusionGEN loads the installer before attempting the CMS
database connection.

### Requirements

Resolve every failed PHP, extension, path, and writeability check before
continuing.

### CMS database

Enter the dedicated CMS database connection. FusionGEN writes the active
connection configuration and generates the private application encryption key.
The encrypted `app/Config/connections.php` and its separate
`app/Config/connections.key.php` must both be backed up securely. Do not edit the
encrypted envelope manually or replace a missing key with a newly generated one.
Repeating the installer may replace previously generated installer configuration
so a failed setup can be corrected.

### Schema

Initialize the empty CMS schema. Do not point this step at an auth, characters,
or world database.

### Realms

For every realm:

1. select the exact emulator/core;
2. enter auth connection details;
3. enter the separate characters connection details;
4. enter the separate world connection details;
5. configure SOAP or RA only when supported and wanted;
6. test each database connection independently.

The first realm determines the emulator behavior used for account password and
TOTP operations. A console health check may fail while the game server is
offline without preventing realm setup. Database errors must still be corrected.

Realm credentials that must later be used are encrypted, not hashed. A hash
would make a database, SMTP, SOAP, RA, or gateway password impossible to use.

### Site settings

Set the required site title and optional description. Configure the default
language and other public settings. CAPTCHA, mail, caching, maintenance, and
external service settings can also be completed later in the ACP.

FusionCaptcha is enabled as the default CAPTCHA provider for new installations.
It runs locally and needs no API credentials. The image CAPTCHA, Google
reCAPTCHA v2/v3, and Cloudflare Turnstile remain selectable in the ACP under
the security settings.

### Owner

Select or create the initial owner according to the installer fields and set the
separate ACP password with 8–128 characters (letters, numbers, spaces and symbols).
Existing numeric PINs remain valid for unlocking until changed. Keep the account
password and ACP password separate.

### Finish

The final step validates every required CMS table and column, applies pending
module migrations, publishes module/theme assets, grants the owner
manifest-defined permissions, enables the standard themes, and atomically
writes:

```text
writable/install/installed.lock
```

If finalization fails, FusionGEN intentionally remains unlocked. Fix the first
logged error and repeat the final step. Do not create the lock manually to hide
an incomplete installation.

## 8. Production hardening

After a successful installation:

1. confirm `writable/install/installed.lock` exists;
2. set `CI_ENVIRONMENT = production`;
3. enable HTTPS and secure cookies;
4. ensure the repository root cannot be served directly;
5. keep directory listing disabled;
6. verify `.env`, `app/Config`, `writable`, `uploads`, backups, and private keys
   are not downloadable;
7. remove module-directory write access when ACP ZIP uploads are not used;
8. test mail-based password recovery;
9. configure and test the selected CAPTCHA provider;
10. verify login, registration, UCP, ACP password, TOTP, realms, modules, themes,
    backups, and update checks;
11. review logs for warnings without exposing them publicly;
12. create and test an off-server backup.

Do not delete the installer controller. The installation lock gates installer
access without making future updates depend on missing source files.

## 9. Updating an existing installation

Create a CMS and filesystem backup before an update. Preserve:

```text
.env
app/Config/connections.php
app/Config/connections.key.php
app/Config/fusion.php
app/Config/mail.php
app/Config/owner-config.php
writable/
uploads/
public/uploads/
```

An update may replace code and `.dist` defaults but must not replace active
operator configuration. Do not unpack a release blindly over a live site unless
the release instructions explicitly support that update path.

## 10. Troubleshooting

### The installer does not open

- Confirm `writable/install/installed.lock` does not already exist.
- Confirm the virtual host points to `public/`.
- Confirm rewrite rules send non-file requests to `public/index.php`.
- Check the PHP/web-server error log.

### CSS or JavaScript is missing

- Confirm `public/assets/modules` and `public/assets/themes` are writable.
- Repeat module/theme asset synchronization through the ACP.
- Do not manually copy or edit the generated published asset directories.
- Clear the browser cache after asset URLs change.

### The browser installer reports a missing extension

Enable it for the domain's PHP runtime in the hosting panel or ask the provider.
On a self-managed server, enable it for Apache/PHP-FPM and restart that service.
CLI and web PHP can use different versions and `php.ini` files; a working local
shell command does not prove that the web extension is enabled.

### Installation completes without a lock

Read the first finalization error in `writable/logs`. Invalid manifests, unsafe
assets, unwritable paths, or module boot failures intentionally prevent the lock.

### It works on Windows but fails on Linux

Check exact filename and directory case. PSR-4 namespace paths such as `Config`
and `Controllers` are case-sensitive on Linux and must match their namespaces.
