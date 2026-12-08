<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use CodeIgniter\CodeIgniter;
use Composer\InstalledVersions;

/** Provides a deliberately limited, non-sensitive runtime summary for the ACP. */
final class RuntimeInformation
{
    /**
     * @return array{
     *     phpVersion: string,
     *     codeIgniterVersion: string,
     *     smartyVersion: string,
     *     phpSapi: string,
     *     webServer: string,
     *     operatingSystem: string,
     *     memoryLimit: string,
     *     uploadLimit: string,
     *     postLimit: string,
     *     executionTimeLimit: string
     * }
     */
    public function read(): array
    {
        return [
            'phpVersion' => PHP_VERSION,
            'codeIgniterVersion' => CodeIgniter::CI_VERSION,
            'smartyVersion' => $this->packageVersion('smarty/smarty'),
            'phpSapi' => PHP_SAPI,
            'webServer' => $this->webServer(),
            'operatingSystem' => PHP_OS_FAMILY,
            'memoryLimit' => $this->iniValue('memory_limit'),
            'uploadLimit' => $this->iniValue('upload_max_filesize'),
            'postLimit' => $this->iniValue('post_max_size'),
            'executionTimeLimit' => $this->iniValue('max_execution_time'),
        ];
    }

    private function packageVersion(string $package): string
    {
        if (!class_exists(InstalledVersions::class) || !InstalledVersions::isInstalled($package)) {
            return '';
        }

        return InstalledVersions::getPrettyVersion($package) ?? '';
    }

    private function webServer(): string
    {
        if (PHP_SAPI === 'cli-server') {
            return 'php-development';
        }

        $software = strtolower((string) ($_SERVER['SERVER_SOFTWARE'] ?? ''));
        foreach ([
            'litespeed' => 'LiteSpeed',
            'nginx' => 'nginx',
            'apache' => 'Apache',
            'caddy' => 'Caddy',
        ] as $needle => $name) {
            if (str_contains($software, $needle)) {
                return $name;
            }
        }

        return '';
    }

    private function iniValue(string $name): string
    {
        $value = ini_get($name);

        return is_string($value) && trim($value) !== '' ? trim($value) : '';
    }
}
