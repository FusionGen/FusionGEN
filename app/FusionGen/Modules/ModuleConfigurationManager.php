<?php

namespace FusionGen\Modules;

use FusionGen\Configuration\PhpArrayExporter;
use RuntimeException;

/**
 * Reads and writes operator-owned module Config/*.php files.
 * Config/Configuration.php limits which fields the administration UI may change.
 *
 * @phpstan-type ConfigurationField array{
 *     name: string,
 *     type: string,
 *     label: string,
 *     help: string|null,
 *     value: bool|int|string|list<int>|array<string, string>,
 *     options: array<string, string>,
 *     min: int|null,
 *     max: int|null,
 *     keyMin: int|null,
 *     keyMax: int|null,
 *     requiredKeys: list<int>,
 *     allowEmptyList: bool,
 *     allowedHosts: list<string>
 * }
 * @phpstan-type ConfigurationDefinition array{
 *     file: string,
 *     type: string,
 *     label: string,
 *     help: string|null,
 *     choiceProvider: class-string<ModuleConfigurationChoiceProvider>|null,
 *     min: int|null,
 *     max: int|null,
 *     keyMin: int|null,
 *     keyMax: int|null,
 *     requiredKeys: list<int>,
 *     allowEmptyList: bool,
 *     allowedHosts: list<string>
 * }
 */
final class ModuleConfigurationManager
{
    public function __construct(
        private readonly ModuleDiscovery $discovery,
        private readonly ?ModuleAutoloader $autoloader = null,
    ) {
    }

    /**
     * @return array{slug: string, name: string, fields: list<ConfigurationField>}
     */
    public function configuration(string $slug): array
    {
        $module = $this->module($slug);
        $definitions = $this->definitions($module['path']);
        $files = $this->files($module['path'], $definitions);
        $fields = [];
        foreach ($definitions as $name => $definition) {
            if (!array_key_exists($name, $files[$definition['file']])) {
                throw new RuntimeException(sprintf(
                    'Module configuration file "%s" does not define "%s".',
                    $definition['file'],
                    $name,
                ));
            }
            $options = $this->choiceOptions($definition);
            $fields[] = [
                'name' => $name,
                'type' => $definition['type'],
                'allowEmptyList' => $definition['allowEmptyList'],
                'label' => $definition['label'],
                'help' => $definition['help'],
                'value' => $this->normalize(
                    $files[$definition['file']][$name],
                    $definition,
                    $options,
                ),
                'options' => $options,
                'min' => $definition['min'],
                'max' => $definition['max'],
                'keyMin' => $definition['keyMin'],
                'keyMax' => $definition['keyMax'],
                'requiredKeys' => $definition['requiredKeys'],
                'allowedHosts' => $definition['allowedHosts'],
            ];
        }

        return ['slug' => $slug, 'name' => (string) ($module['manifest']['name'] ?? $slug), 'fields' => $fields];
    }

    public function hasConfiguration(string $slug): bool
    {
        return $this->definitions($this->module($slug)['path']) !== [];
    }

    /** @param array<string, mixed> $values */
    public function save(string $slug, array $values): void
    {
        $module = $this->module($slug);
        $definitions = $this->definitions($module['path']);
        if (array_diff(array_keys($values), array_keys($definitions)) !== []) {
            throw new RuntimeException('The submitted module configuration contains unknown fields.');
        }

        $files = $this->files($module['path'], $definitions);
        foreach ($definitions as $name => $definition) {
            if (!array_key_exists($name, $values)) {
                throw new RuntimeException('The submitted module configuration is incomplete.');
            }
            $files[$definition['file']][$name] = $this->normalize(
                $values[$name],
                $definition,
                $this->choiceOptions($definition),
            );
        }

        foreach ($files as $file => $configuration) {
            $this->writeFile($module['path'], $file, $configuration);
        }
    }

    /**
     * @return array<string, ConfigurationDefinition>
     */
    private function definitions(string $modulePath): array
    {
        $metadata = 'Config/Configuration.php';
        $candidate = $modulePath
            . DIRECTORY_SEPARATOR
            . 'Config'
            . DIRECTORY_SEPARATOR
            . 'Configuration.php';
        if (!is_file($candidate)) {
            return [];
        }

        $configuration = require $this->configurationPath(
            $modulePath,
            $metadata,
        );
        if (!is_array($configuration)) {
            throw new RuntimeException(
                'The module configuration metadata must return an array.',
            );
        }

        $normalized = [];
        foreach ($configuration as $name => $definition) {
            if (!is_string($name) || preg_match('/^[a-z][a-z0-9_]{0,63}$/', $name) !== 1 || !is_array($definition)) {
                throw new RuntimeException(
                    'The module configuration metadata has an invalid field.',
                );
            }
            $type = $definition['type'] ?? null;
            $allowEmptyList = $definition['allow_empty_list'] ?? false;
            if (!is_bool($allowEmptyList) || ($allowEmptyList && $type !== 'integer_list')) {
                throw new RuntimeException('Only integer lists can permit an empty list.');
            }
            $label = $definition['label'] ?? null;
            $help = $definition['help'] ?? null;
            $choiceProvider = $definition['choice_provider'] ?? null;
            $file = $definition['file'] ?? 'Config/Settings.php';
            $min = $definition['min'] ?? null;
            $max = $definition['max'] ?? null;
            $keyMin = $definition['key_min'] ?? null;
            $keyMax = $definition['key_max'] ?? null;
            $requiredKeys = $definition['required_keys'] ?? [];
            $allowedHosts = $definition['allowed_hosts'] ?? [];
            if (in_array($type, ['string', 'localized_string'], true)) {
                $min ??= 0;
                $max ??= 1_000;
            }
            if ($type === 'numeric_identifier') {
                $min ??= 1;
                $max ??= 64;
            }
            if ($type === 'trusted_https_url') {
                $min ??= 0;
                $max ??= 2_048;
            }
            if (
                !is_string($type)
                || !in_array(
                    $type,
                    [
                        'string',
                        'localized_string',
                        'integer',
                        'integer_list',
                        'boolean',
                        'choice',
                        'decimal',
                        'currency_code',
                        'console_command',
                        'integer_map',
                        'numeric_identifier',
                        'trusted_https_url',
                    ],
                    true,
                )
                || !is_string($label)
                || preg_match('/^[A-Za-z][A-Za-z0-9_]*(?:\.[A-Za-z][A-Za-z0-9_]*)+$/', $label) !== 1
                || ($help !== null && (
                    !is_string($help)
                    || preg_match('/^[A-Za-z][A-Za-z0-9_]*(?:\.[A-Za-z][A-Za-z0-9_]*)+$/', $help) !== 1
                ))
                || ($type === 'choice' && (
                    !is_string($choiceProvider)
                    || !is_subclass_of($choiceProvider, ModuleConfigurationChoiceProvider::class)
                ))
                || ($type !== 'choice' && $choiceProvider !== null)
                || !is_string($file)
                || preg_match('#^Config/[A-Za-z][A-Za-z0-9_]{0,63}\.php$#', $file) !== 1
                || in_array($file, [
                    'Config/Configuration.php',
                    'Config/Routes.php',
                    'Config/Services.php',
                ], true)
                || ($min !== null && !is_int($min))
                || ($max !== null && !is_int($max))
                || ($min !== null && $max !== null && $min > $max)
                || (!in_array(
                    $type,
                    [
                        'integer',
                        'integer_list',
                        'integer_map',
                        'string',
                        'localized_string',
                        'numeric_identifier',
                        'trusted_https_url',
                    ],
                    true,
                )
                    && ($min !== null || $max !== null))
                || !$this->validIntegerMapMetadata(
                    $type,
                    $keyMin,
                    $keyMax,
                    $min,
                    $max,
                    $requiredKeys,
                )
                || !$this->validTrustedUrlMetadata($type, $allowedHosts)
            ) {
                throw new RuntimeException(
                    'The module configuration metadata has an invalid field definition.',
                );
            }
            $normalized[$name] = compact(
                'file',
                'type',
                'label',
                'help',
                'choiceProvider',
                'min',
                'max',
                'keyMin',
                'keyMax',
                'requiredKeys',
                'allowEmptyList',
                'allowedHosts',
            );
        }

        return $normalized;
    }

    /**
     * @param ConfigurationDefinition $definition
     */
    private function normalize(
        mixed $value,
        array $definition,
        array $choiceOptions = [],
    ): bool|int|string|array
    {
        if (
            !is_bool($value)
            && !is_int($value)
            && !is_string($value)
            && !is_array($value)
            && !($definition['type'] === 'decimal' && is_float($value))
        ) {
            throw new RuntimeException('The module configuration contains an invalid value.');
        }
        if (!in_array($definition['type'], ['integer_list', 'localized_string'], true) && is_array($value)) {
            throw new RuntimeException('The module configuration contains an invalid scalar value.');
        }

        return match ($definition['type']) {
            'boolean' => $this->boolean($value),
            'integer' => $this->integer($value, $definition['min'], $definition['max']),
            'integer_list' => $this->integerList($value, $definition['min'], $definition['max'], $definition['allowEmptyList']),
            'string' => $this->string($value, $definition['min'], $definition['max']),
            'localized_string' => $this->localizedString($value, $definition['min'], $definition['max']),
            'choice' => $this->choice($value, $choiceOptions),
            'decimal' => $this->decimal($value),
            'currency_code' => $this->currencyCode($value),
            'console_command' => $this->consoleCommand($value),
            'integer_map' => ModuleConfigurationStructuredValue::integerMap(
                $value,
                $definition['keyMin'],
                $definition['keyMax'],
                $definition['min'],
                $definition['max'],
                $definition['requiredKeys'],
            ),
            'numeric_identifier' => ModuleConfigurationStructuredValue::numericIdentifier(
                $value,
                $definition['min'],
                $definition['max'],
            ),
            'trusted_https_url' => ModuleConfigurationStructuredValue::trustedHttpsUrl(
                $value,
                $definition['allowedHosts'],
                $definition['max'],
            ),
        };
    }

    private function boolean(bool|int|string $value): bool
    {
        if ($value === true || $value === 1 || $value === '1') {
            return true;
        }
        if ($value === false || $value === 0 || $value === '0') {
            return false;
        }

        throw new RuntimeException('The module configuration contains an invalid boolean value.');
    }

    private function integer(bool|int|string $value, ?int $min, ?int $max): int
    {
        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            throw new RuntimeException('The module configuration contains an invalid integer value.');
        }
        $value = (int) $value;
        if (($min !== null && $value < $min) || ($max !== null && $value > $max)) {
            throw new RuntimeException('The module configuration integer is outside its allowed range.');
        }

        return $value;
    }

    /** @return list<int> */
    private function integerList(
        bool|int|string|array $value,
        ?int $min,
        ?int $max,
        bool $allowEmptyList,
    ): array
    {
        if ($allowEmptyList && ($value === [] || $value === '')) {
            return [];
        }
        $values = is_array($value) ? $value : explode(',', (string) $value);
        if ($values === [] || count($values) > 100) {
            throw new RuntimeException('The module configuration integer list has an invalid size.');
        }

        $normalized = [];
        foreach ($values as $entry) {
            if (!is_int($entry) && !is_string($entry)) {
                throw new RuntimeException('The module configuration contains an invalid integer list.');
            }
            $entry = is_string($entry) ? trim($entry) : $entry;
            $integer = $this->integer($entry, $min, $max);
            $normalized[$integer] = $integer;
        }

        return array_values($normalized);
    }

    private function string(bool|int|string $value, ?int $min, ?int $max): string
    {
        $value = is_string($value) ? $value : (string) $value;
        $length = mb_strlen($value, 'UTF-8');
        if (($min !== null && $length < $min) || ($max !== null && $length > $max)) {
            throw new RuntimeException('The module configuration string is outside its allowed length.');
        }

        return $value;
    }

    /** @return array<string, string> */
    private function localizedString(mixed $value, ?int $min, ?int $max): array
    {
        if (!is_array($value)) {
            throw new RuntimeException('The module configuration contains invalid localized text.');
        }

        $locales = config(\Config\App::class)->supportedLocales;
        if (array_diff(array_keys($value), $locales) !== [] || array_diff($locales, array_keys($value)) !== []) {
            throw new RuntimeException('The module configuration contains unsupported localized text.');
        }

        $translations = [];
        foreach ($locales as $locale) {
            if (!is_string($locale) || !is_string($value[$locale] ?? null)) {
                throw new RuntimeException('The module configuration contains invalid localized text.');
            }
            $translations[$locale] = $this->string($value[$locale], $min, $max);
        }

        return $translations;
    }

    /** @param array<string, string> $options */
    private function choice(mixed $value, array $options): string
    {
        if (!is_string($value) || !array_key_exists($value, $options)) {
            throw new RuntimeException('The module configuration contains an invalid choice.');
        }

        return $value;
    }

    private function decimal(mixed $value): string
    {
        if (!is_int($value) && !is_float($value) && !is_string($value)) {
            throw new RuntimeException('The module configuration contains an invalid decimal value.');
        }

        if (is_float($value)) {
            if (!is_finite($value)) {
                throw new RuntimeException('The module configuration contains an invalid decimal value.');
            }
            $value = rtrim(rtrim(sprintf('%.12F', $value), '0'), '.');
            $value = $value === '-0' ? '0' : $value;
        } else {
            $value = trim((string) $value);
        }
        if (
            preg_match('/^-?(?:0|[1-9][0-9]{0,19})(?:\.[0-9]{1,12})?$/D', $value) !== 1
            || !is_finite((float) $value)
        ) {
            throw new RuntimeException('The module configuration contains an invalid decimal value.');
        }

        return $value;
    }

    private function currencyCode(mixed $value): string
    {
        if (!is_string($value)) {
            throw new RuntimeException('The module configuration contains an invalid currency code.');
        }

        $value = strtoupper(trim($value));
        if (preg_match('/^[A-Z]{3}$/D', $value) !== 1) {
            throw new RuntimeException('The module configuration contains an invalid currency code.');
        }

        return $value;
    }

    private function consoleCommand(mixed $value): string
    {
        if (!is_string($value)) {
            throw new RuntimeException('The module configuration contains an invalid console command.');
        }

        $value = trim($value);
        if (preg_match('/^\.[a-z]{2,}(?: [a-z]+)*$/D', $value) !== 1 || strlen($value) > 60) {
            throw new RuntimeException('The module configuration contains an invalid console command.');
        }

        return $value;
    }

    private function validIntegerMapMetadata(
        mixed $type,
        mixed $keyMinimum,
        mixed $keyMaximum,
        mixed $valueMinimum,
        mixed $valueMaximum,
        mixed $requiredKeys,
    ): bool
    {
        if ($type !== 'integer_map') {
            return $keyMinimum === null && $keyMaximum === null && $requiredKeys === [];
        }
        if (
            !is_int($keyMinimum)
            || !is_int($keyMaximum)
            || $keyMinimum > $keyMaximum
            || !is_int($valueMinimum)
            || !is_int($valueMaximum)
            || !is_array($requiredKeys)
            || !array_is_list($requiredKeys)
            || count($requiredKeys) > 100
        ) {
            return false;
        }

        $seen = [];
        foreach ($requiredKeys as $key) {
            if (
                !is_int($key)
                || $key < $keyMinimum
                || $key > $keyMaximum
                || isset($seen[$key])
            ) {
                return false;
            }
            $seen[$key] = true;
        }

        return true;
    }

    private function validTrustedUrlMetadata(mixed $type, mixed $allowedHosts): bool
    {
        if ($type !== 'trusted_https_url') {
            return $allowedHosts === [];
        }
        if (
            !is_array($allowedHosts)
            || !array_is_list($allowedHosts)
            || $allowedHosts === []
            || count($allowedHosts) > 20
        ) {
            return false;
        }

        $seen = [];
        foreach ($allowedHosts as $host) {
            if (
                !is_string($host)
                || preg_match('/^[a-z0-9](?:[a-z0-9.-]{0,251}[a-z0-9])?$/D', $host) !== 1
                || isset($seen[$host])
            ) {
                return false;
            }
            $seen[$host] = true;
        }

        return true;
    }

    /**
     * @param ConfigurationDefinition $definition
     * @return array<string, string>
     */
    private function choiceOptions(array $definition): array
    {
        $provider = $definition['choiceProvider'];
        if ($provider === null) {
            return [];
        }

        $options = $provider::options();
        if ($options === [] || count($options) > 100) {
            throw new RuntimeException('The module configuration choice provider returned an invalid option count.');
        }

        $normalized = [];
        foreach ($options as $value => $label) {
            if (
                !is_string($value)
                || preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.-]{0,63}$/D', $value) !== 1
                || !is_string($label)
                || trim($label) === ''
                || mb_strlen($label, 'UTF-8') > 120
            ) {
                throw new RuntimeException('The module configuration choice provider returned an invalid option.');
            }
            $normalized[$value] = trim($label);
        }

        return $normalized;
    }

    /**
     * @param array<string, ConfigurationDefinition> $definitions
     * @return array<string, array<string, mixed>>
     */
    private function files(string $modulePath, array $definitions): array
    {
        $files = [];
        foreach ($definitions as $definition) {
            $files[$definition['file']] ??= $this->readFile($modulePath, $definition['file']);
        }

        return $files;
    }

    /** @return array<string, mixed> */
    private function readFile(string $modulePath, string $file): array
    {
        $path = $this->configurationPath($modulePath, $file);
        $configuration = require $path;
        if (!is_array($configuration)) {
            throw new RuntimeException(sprintf('Module configuration file "%s" must return an array.', $file));
        }
        if (!$this->isExportable($configuration)) {
            throw new RuntimeException(sprintf('Module configuration file "%s" contains an unsupported value.', $file));
        }

        return $configuration;
    }

    /** @param array<string, mixed> $configuration */
    private function writeFile(string $modulePath, string $file, array $configuration): void
    {
        if (!$this->isExportable($configuration)) {
            throw new RuntimeException(sprintf('Module configuration file "%s" contains an unsupported value.', $file));
        }
        $path = $this->configurationPath($modulePath, $file);
        $temporary = dirname($path)
            . DIRECTORY_SEPARATOR
            . '.'
            . basename($path)
            . '-'
            . bin2hex(random_bytes(12))
            . '.tmp';
        $contents = "<?php\n\nreturn " . PhpArrayExporter::export($configuration) . ";\n";
        if (file_put_contents($temporary, $contents, LOCK_EX) === false || !rename($temporary, $path)) {
            if (is_file($temporary)) {
                unlink($temporary);
            }
            throw new RuntimeException(sprintf('Module configuration file "%s" could not be saved.', $file));
        }
    }

    private function configurationPath(string $modulePath, string $file): string
    {
        $moduleRoot = realpath($modulePath);
        $path = $modulePath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $file);
        $resolvedPath = realpath($path);
        if (
            $moduleRoot === false
            || $resolvedPath === false
            || !is_file($resolvedPath)
            || is_link($path)
            || !str_starts_with($resolvedPath, $moduleRoot . DIRECTORY_SEPARATOR)
        ) {
            throw new RuntimeException(sprintf('Module configuration file "%s" is unavailable or unsafe.', $file));
        }

        return $resolvedPath;
    }

    private function isExportable(mixed $value): bool
    {
        if ($value === null || is_bool($value) || is_int($value) || is_float($value) || is_string($value)) {
            return true;
        }
        if (!is_array($value)) {
            return false;
        }
        foreach ($value as $key => $entry) {
            if ((!is_int($key) && !is_string($key)) || !$this->isExportable($entry)) {
                return false;
            }
        }

        return true;
    }

    /** @return array{slug: string, path: string, manifest: array<string, mixed>} */
    private function module(string $slug): array
    {
        if (preg_match('/^[a-z][a-z0-9_-]*$/', $slug) !== 1) {
            throw new RuntimeException('Module slug is invalid.');
        }
        foreach ($this->discovery->discover() as $module) {
            if ($module['slug'] === $slug) {
                $this->autoloader?->registerDiscoveredNamespace($slug, $module['path']);

                return $module;
            }
        }

        throw new RuntimeException('Module does not exist or has an invalid manifest.');
    }
}
