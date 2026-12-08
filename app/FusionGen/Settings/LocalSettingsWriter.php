<?php

namespace FusionGen\Settings;

use FusionGen\Configuration\PhpArrayExporter;
use RuntimeException;

/** Atomically updates the local CMS and SMTP configuration files. */
final class LocalSettingsWriter
{
    /** @param array<string, bool|int|string> $site
     *  @param array<string, bool|int|string> $mail
     */
    public function __construct(
        private readonly string $sitePath,
        private readonly string $mailPath,
        private readonly array $site,
        private readonly array $mail,
    ) {
    }

    /** @param array<string, bool|int|string> $values */
    public function updateSite(array $values): void
    {
        $current = $this->current($this->sitePath);
        $values = $this->only($values, array_keys($this->site));
        foreach (['recaptcha_secret_key', 'turnstile_secret_key'] as $secret) {
            if (($values[$secret] ?? '') === '' && is_string($current[$secret] ?? null)) {
                $values[$secret] = $current[$secret];
            }
        }

        $this->write($this->sitePath, array_replace($this->site, $current, $values));
    }

    /** @param array<string, bool|int|string> $values */
    public function updateMail(array $values): void
    {
        $current = $this->current($this->mailPath);
        $values = $this->only($values, array_keys($this->mail));
        if (($values['password'] ?? '') === '' && is_string($current['password'] ?? null)) {
            $values['password'] = $current['password'];
        }

        $this->write($this->mailPath, array_replace($this->mail, $current, $values));
    }

    /** @param list<string> $keys
     *  @param array<string, bool|int|string> $values
     *  @return array<string, bool|int|string>
     */
    private function only(array $values, array $keys): array
    {
        $allowed = array_fill_keys($keys, true);

        return array_filter(
            $values,
            static fn (string $key): bool => isset($allowed[$key]),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /** @return array<string, bool|int|string> */
    private function current(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }
        if (is_link($path)) {
            throw new RuntimeException('The local configuration path is unsafe.');
        }
        $directory = $this->configurationDirectory($path);
        $resolved = realpath($path);
        if ($resolved === false || !$this->isWithin($resolved, $directory)) {
            throw new RuntimeException('The local configuration path is unsafe.');
        }

        $values = require $resolved;
        if (!is_array($values)) {
            throw new RuntimeException('The local configuration is invalid.');
        }

        return $values;
    }

    /** @param array<string, bool|int|string> $values */
    private function write(string $path, array $values): void
    {
        $directory = $this->configurationDirectory($path);
        if (
            !is_writable($directory)
            || is_link($path)
            || (file_exists($path) && !is_file($path))
        ) {
            throw new RuntimeException('The local configuration directory is not writable.');
        }

        $temporary = tempnam($directory, 'fusiongen-settings-');
        if ($temporary === false) {
            throw new RuntimeException('The local configuration cannot be prepared.');
        }

        $contents = '<?php' . PHP_EOL . PHP_EOL . 'return ' . PhpArrayExporter::export($values) . ';' . PHP_EOL;
        if (file_put_contents($temporary, $contents, LOCK_EX) === false) {
            if (is_file($temporary)) {
                unlink($temporary);
            }

            throw new RuntimeException('The local configuration cannot be written.');
        }

        @chmod($temporary, 0600);
        $previous = null;
        if (is_file($path)) {
            $previous = $path . '.previous-' . bin2hex(random_bytes(8));
            if (!rename($path, $previous)) {
                @unlink($temporary);
                throw new RuntimeException('The local configuration cannot be replaced.');
            }
        }
        if (!rename($temporary, $path)) {
            @unlink($temporary);
            if ($previous !== null) {
                @rename($previous, $path);
            }
            throw new RuntimeException('The local configuration cannot be written.');
        }
        if ($previous !== null) {
            @unlink($previous);
        }

        @chmod($path, 0600);
    }

    private function configurationDirectory(string $path): string
    {
        $applicationRoot = realpath(APPPATH);
        $directoryPath = dirname($path);
        $directory = realpath($directoryPath);
        if (
            $applicationRoot === false
            || $directory === false
            || is_link($directoryPath)
            || !$this->isWithin($directory, $applicationRoot)
        ) {
            throw new RuntimeException('The local configuration path is unsafe.');
        }

        return $directory;
    }

    private function isWithin(string $path, string $root): bool
    {
        $root = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $root), DIRECTORY_SEPARATOR);
        $candidate = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        if (PHP_OS_FAMILY === 'Windows') {
            $root = strtolower($root);
            $candidate = strtolower($candidate);
        }

        return str_starts_with($candidate, $root . DIRECTORY_SEPARATOR);
    }
}
