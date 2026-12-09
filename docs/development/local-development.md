# Optional local development

This guide is for developers with a trusted local machine and CLI access.
It is not the normal deployment workflow. Shared-hosting operators use the
[browser installation guide](../installation/installation.md); they do not need
Git, Composer, or a development server on their hosting account.

## Git checkout

```console
git clone --branch fgen_v3 --single-branch https://github.com/FusionGen/FusionGEN.git fusiongen
cd fusiongen
```

Use the dependencies from the same version. Composer is needed only for
deliberate dependency work and release builds; check CLI PHP's version and
extensions separately from Apache/PHP-FPM when doing that work.

## Local web server

Apache/XAMPP, Nginx, or IIS with `public/` as the document root can be used for
development too. When configured with a local certificate, they also allow
testing HTTPS behavior. Production must remain in production mode with HTTPS.

For an optional HTTP-only development server on your own machine, copy
`.env.example` to `.env` outside `public/` and explicitly select:

```ini
CI_ENVIRONMENT = development
```

Then run:

```console
php spark serve --host 127.0.0.1 --port 8080
```

Open `http://127.0.0.1:8080/install`, not an HTTPS URL. Never bind this test
server to a public interface or use it for production. An explicit local
`app.forceGlobalSecureRequests = true`, a configured HTTPS base URL, or browser
HTTPS-only behavior can still require HTTPS. In that case use a TLS-capable
local Apache/Nginx/IIS setup instead of weakening production security.

## Unsupported SSL request

The built-in PHP HTTP server does not terminate TLS. An HTTPS request sent to
it produces `Invalid request (Unsupported SSL request)`. The default
`.env.example` selects production mode, and FusionGEN forces HTTPS in that
mode. Starting an HTTP-only local server with those production defaults can
therefore redirect its own HTTP requests to an unsupported HTTPS endpoint.
This is a protocol/configuration mismatch, not a general inability to load
FusionGEN configuration.

## Disabled process functions

The optional development-server command needs the CLI PHP `passthru()` function.
If the local PHP administrator disables it, the framework command can report
`Call to undefined function CodeIgniter\Commands\Server\passthru()`.
Do not bypass that restriction. Use Apache/Nginx/IIS, or ask the administrator
of your local development PHP installation about its CLI policy.

This restriction does not require enabling process functions for the browser
installer. Native installer migrations call the CI4 migration service directly;
they do not start a development server or shell out to Spark.
