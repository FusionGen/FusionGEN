<?php

namespace FusionGen\Installation;

use FusionGen\Configuration\PhpArrayExporter;
use FusionGen\Http\RequestBaseUrlDetector;
use RuntimeException;

/** Atomically writes private FusionGEN CMS configuration after installation. */
final class FusionConfigurationWriter
{
    public function __construct(
        private readonly string $path,
        private readonly string $defaultsPath,
    ) {
    }

    public function write(string $title, string $description, string $baseUrl, int $maxExpansion): void
    {
        if ($title === '' || mb_strlen($title) > 120 || mb_strlen($description) > 1_000) {
            throw new RuntimeException('Fusion configuration values are invalid.');
        }
        if ($maxExpansion < 0 || $maxExpansion > 11) {
            throw new RuntimeException('Fusion account expansion is invalid.');
        }
        $detected = (new RequestBaseUrlDetector())->fromConfigured($baseUrl);
        if ($detected === null) {
            throw new RuntimeException('Fusion base URL is invalid.');
        }
        if (is_link($this->path)) {
            throw new RuntimeException('Fusion configuration must not be a symbolic link.');
        }

        $directory = dirname($this->path);
        if (!is_dir($directory) || !is_writable($directory)) {
            throw new RuntimeException('Fusion configuration directory is not writable.');
        }
        $configuration = $this->defaults();
        $configuration['title'] = $title;
        $configuration['description'] = $description;
        $configuration['base_url'] = $detected['baseURL'];
        $configuration['max_expansion'] = $maxExpansion;
        $temporary = tempnam($directory, 'fusiongen-config-');
        if ($temporary === false) {
            throw new RuntimeException('Fusion configuration cannot be prepared.');
        }

        $contents = '<?php' . PHP_EOL . PHP_EOL
            . '/** Local FusionGEN configuration. Do not commit this file. */' . PHP_EOL
            . 'return ' . PhpArrayExporter::export($configuration) . ';' . PHP_EOL;
        if (file_put_contents($temporary, $contents, LOCK_EX) === false) {
            if (is_file($temporary)) {
                unlink($temporary);
            }

            throw new RuntimeException('Fusion configuration cannot be written.');
        }

        @chmod($temporary, 0600);
        $backup = null;
        if (is_file($this->path)) {
            $backup = $this->path . '.installer-backup-' . bin2hex(random_bytes(8));
            if (!rename($this->path, $backup)) {
                unlink($temporary);

                throw new RuntimeException('Existing Fusion configuration cannot be replaced.');
            }
        }

        if (!rename($temporary, $this->path)) {
            if ($backup !== null) {
                rename($backup, $this->path);
            }
            if (is_file($temporary)) {
                unlink($temporary);
            }

            throw new RuntimeException('Fusion configuration cannot be written.');
        }
        if ($backup !== null && is_file($backup)) {
            unlink($backup);
        }

        @chmod($this->path, 0600);
    }

    /** @return array<string, bool|int|string> */
    private function defaults(): array
    {
        if (!is_file($this->defaultsPath) || is_link($this->defaultsPath)) {
            throw new RuntimeException('Fusion configuration defaults are unavailable.');
        }

        $defaults = require $this->defaultsPath;
        if (!is_array($defaults)) {
            throw new RuntimeException('Fusion configuration defaults are invalid.');
        }
        foreach ($defaults as $key => $value) {
            if (!is_string($key) || (!is_string($value) && !is_int($value) && !is_bool($value))) {
                throw new RuntimeException('Fusion configuration defaults are invalid.');
            }
        }
        if (!array_key_exists('title', $defaults) || !array_key_exists('description', $defaults)) {
            throw new RuntimeException('Fusion configuration defaults are incomplete.');
        }

        return $defaults;
    }
}
