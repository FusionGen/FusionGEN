# Configuration, services, and events

## Operator configuration

Purpose-specific PHP arrays under the module's `Config/` directory are the
operator-editable source of truth. Use `.dist` for updateable defaults and the
matching file without `.dist` for active local values.

A signed release may preserve a new active module configuration only when the
same archive contains its matching `.php.dist` template. Routes, services,
events, callback definitions, and choice providers remain release-owned.

`Config/Configuration.php` declares only fields that the generic ACP module
configuration page may safely edit:

```php
<?php

declare(strict_types=1);

return [
    'headline' => [
        'file' => 'Config/Settings.php',
        'type' => 'string',
        'label' => 'Example.configHeadline',
        'help' => 'Example.configHeadlineHelp',
        'max' => 160,
    ],
    'result_limit' => [
        'file' => 'Config/Settings.php',
        'type' => 'integer',
        'label' => 'Example.configResultLimit',
        'min' => 1,
        'max' => 100,
    ],
    'mode' => [
        'file' => 'Config/Settings.php',
        'type' => 'choice',
        'label' => 'Example.configMode',
        'choice_provider' => 'Modules\\Example\\Config\\ModeChoices',
    ],
];
```

The generic ACP derives localized input-format and range hints from this
metadata. Use `localized_string` for a short map containing every supported CMS
locale; the form renders one Bootstrap tab per language. Module-specific
`help` keys are optional and are displayed before the generated constraint
hint.

Use `choice` with a `choice_provider` class implementing
`ModuleConfigurationChoiceProvider` when a setting has a fixed or discoverable
set of valid values. Return translated display labels from `options()`; stored
option keys must be short identifiers containing only letters, digits, dots,
underscores, and hyphens.

Use `decimal`, `currency_code`, and `console_command` instead of unrestricted
text for finite coordinates, three-letter ISO currency codes, and fixed remote
console command prefixes. Append character names or other dynamic arguments in
trusted application code after validating them separately.

Use `integer_map` with key/value bounds for compact numeric mappings. Add
`required_keys` when every listed key must exist. Use `numeric_identifier` for
digit-only external IDs and `trusted_https_url` with `allowed_hosts` for
operator links that must not escape a known set of HTTPS origins.

Do not put secrets in manifest metadata. Do not make operators edit generated
PHP classes when a plain configuration array is sufficient.

## Module services

`Config/Services.php` is discovered by convention. It is not registered in the
central `app/Config/Services.php`.

```php
final class Services
{
    private static ?ExampleService $example = null;

    public static function example(bool $getShared = true): ExampleService
    {
        if ($getShared && self::$example !== null) {
            return self::$example;
        }

        $service = new ExampleService();
        if ($getShared) {
            self::$example = $service;
        }

        return $service;
    }
}
```

Resolve it with `module_service('example', 'example')`. Return a new instance
when `$getShared` is false. Use constructor injection inside the module instead
of repeatedly calling global services throughout domain logic.

## Events

An optional `Config/Events.php` implements `ModuleEventProvider`. Enabled modules
register it automatically. Event callbacks must be fast, bounded, idempotent
where possible, and safe when an optional external system is offline.

Do not use an event to run schema changes, send duplicate payments, or start
unbounded work on every request. Request-based maintenance uses locks and a
schedule check before dispatching background work.

The Register module exposes these lifecycle events:

- `fusiongen.registration.pageOpened` receives an immutable
  `RegistrationPageOpenedEvent` containing only the selected locale.
- `fusiongen.account.created` receives an immutable `AccountCreatedEvent`
  after the emulator account transaction commits. It contains the account ID,
  normalized username, authentication realm ID, emulator slug and assigned
  expansion. Passwords, password hashes, activation tokens, email addresses
  and IP addresses are never included.

Account-created listeners must be idempotent. A listener failure is logged but
cannot roll back or hide an account that has already been committed.

An enabled module subscribes without changing FusionGEN core files:

```php
<?php

declare(strict_types=1);

namespace Modules\Example\Config;

use CodeIgniter\Events\Events as CodeIgniterEvents;
use FusionGen\Modules\Events\ModuleEventProvider;
use Modules\Register\Domain\AccountCreatedEvent;

final class Events implements ModuleEventProvider
{
    public function register(): void
    {
        CodeIgniterEvents::on(
            'fusiongen.account.created',
            static function (AccountCreatedEvent $event): void {
                // Queue bounded, idempotent module work for $event->accountId.
            },
        );
    }
}
```

## Configuration compatibility

Adding a setting must not break an existing operator file. Read missing values
with a safe default, update the `.dist` file, and expose the field through
`Configuration.php` when appropriate. Updaters preserve the active file.
