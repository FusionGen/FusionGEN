# FusionGEN v3

FusionGEN is an open-source website and account-management platform for World
of Warcraft emulator projects, built with CodeIgniter 4 and Smarty.

This source tree targets `3.0.0`. Version metadata alone does not publish a
release; test installations and upgrades separately before production use.

## Install FusionGEN

The standard installation runs in your browser on shared hosting, Apache,
Nginx, or IIS. SSH, Git, Composer, and a development server are not required.

1. Download the matching official v3 package or the
   [v3 source archive](https://github.com/FusionGen/FusionGEN/archive/refs/heads/fgen_v3.zip).
2. Upload the complete application, including `vendor/` and hidden files.
3. Set the domain's document root to `public/` and enable HTTPS. Never expose
   the application root or its private configuration.
4. Copy `.env.example` to `.env` outside the webroot. Use
   `CI_ENVIRONMENT = production` on public hosting.
5. Create an empty CMS database and a dedicated database user.
6. Configure writable paths as described in the guide, then open
   `https://your-domain.example/install` and follow the browser installer.

**Read the [installation guide](docs/installation/installation.md)** for hosting
settings, permissions, Windows/IIS, Apache, and Nginx examples.

Already running FusionGEN v2? Use the
[v2 database upgrade guide](docs/installation/v2-upgrade.md). Always work from
backups and a separate database copy, never the only live database.

### Requirements

- PHP 8.2 or newer and MySQL or MariaDB;
- an existing supported WoW emulator installation;
- a web server whose document root can point to `public/`;
- PHP extensions: cURL, Intl, MySQLi, OpenSSL, SOAP, mbstring, JSON, XML, ZIP,
  GMP, and GD.

Production dependencies are included in `vendor/`. Use the complete dependency
set shipped with the same version; do not mix individual files from releases.
Exact dependency versions are recorded in [composer.json](composer.json) and
[composer.lock](composer.lock).

## Included features

- Public news, custom pages, menus, sliders, sideboxes, and multilingual themes.
- Registration, login, account profiles, UCP, sessions, remember-me, and TOTP.
- Armory, character pages, guilds, online lists, and emulator-specific realms.
- Voting, donations, store checkout, messages, and game-account services.
- ACP permissions, module/theme management, mail, backups, logs, and signed updates.

See the [bundled module inventory](docs/reference/module-inventory.md) for the
actual packages. Emulator operations depend on each core's supported schema
and capabilities; a listed module does not guarantee every core supports it.

## Documentation

Start with the [documentation index](docs/README.md), or choose your task:

| Task | Guide |
| --- | --- |
| Install or upgrade | [Installation](docs/installation/installation.md) / [v2 upgrade](docs/installation/v2-upgrade.md) |
| Configure and operate a site | [Configuration](docs/configuration/configuration.md) / [Administration](docs/administration/operations.md) |
| Resolve an installation/runtime problem | [Troubleshooting](docs/troubleshooting/common-problems.md) |
| Develop a module or theme | [Module development](docs/development/module-development.md) / [Theme reference](docs/reference/theme-system.md) |
| Test or publish a release | [Testing and releases](docs/development/testing-release.md) |

## Project layout

```text
app/       Application, shared services, configuration, migrations, installer views
install/   Required CMS SQL schema and optional SQL reference data (not a webroot)
modules/   Discoverable public, account, moderator, and administration modules
public/    Only web document root; contains installer and published browser assets
themes/    Public and administration themes, including theme-owned module overrides
docs/      Operator guides, developer guides, and technical references
examples/  Copyable native module example
tests/     Executable contracts; development use only
tools/     Test, maintenance, and release tools; development use only
writable/  Runtime cache, logs, sessions, temporary data, and installation lock
```

## Contributing and security

For optional developer setup, see [local development](docs/development/local-development.md).
Start new modules from [examples/modules/example](examples/modules/example/README.md)
and follow the [module guide](docs/development/module-development.md).

Keep theme-specific markup, CSS, and JavaScript in the theme's module overrides.
Add or update relevant tests and documentation with behavioral changes.
Read the [code of conduct](.github/CODE_OF_CONDUCT.md) before contributing.
Report vulnerabilities through the [security policy](.github/SECURITY.md), not
in public issues containing credentials or exploit details.

## Authors and acknowledgements

This project exists thanks to its developers, contributors, and prior work:

- [Jesper Lindström](https://github.com/jesperlindstrom)
- [Xavier Geerinck](https://github.com/XavierGeerinck)
- [OMGhixD](https://github.com/OMGhixD-OG)
- [Jiinx](https://github.com/Jiinx)
- [Nightprince](https://github.com/Nightprince)
- [BlizzCMS](https://github.com/WoW-CMS/BlizzCMS)
- [The FusionGEN developers and contributors](https://github.com/FusionGen/FusionGEN/graphs/contributors)

CodeIgniter, Smarty, emulator projects, and community operators also provide
valuable components and compatibility knowledge.

## License

FusionGEN v3 is licensed under the
[GNU Affero General Public License v3.0 or later](LICENSE).
Reused or adapted components remain subject to their respective licenses and
attribution requirements.
