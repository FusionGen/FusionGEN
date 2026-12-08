<?php

namespace FusionGen\Installation;

/** Reports only prerequisite status; it does not alter server configuration. */
final class InstallerPreflight
{
    /** @return array<string, bool> */
    public function checks(): array
    {
        $requiredExtensions = ['mysqli', 'curl', 'openssl', 'soap', 'mbstring', 'intl', 'json', 'xml', 'zip', 'gmp', 'gd'];
        $checks = [
            sprintf((string) lang('Installer.checkPhp'), '8.2') => version_compare(
                PHP_VERSION,
                '8.2',
                '>=',
            ),
        ];
        foreach ($requiredExtensions as $extension) {
            $checks[sprintf(
                (string) lang('Installer.checkExtension'),
                $extension,
            )] = extension_loaded($extension);
        }
        $checks[sprintf(
            (string) lang('Installer.checkRuntimeDependency'),
            'ZipArchive',
        )] = class_exists(\ZipArchive::class);
        $checks[sprintf(
            (string) lang('Installer.checkRuntimeDependency'),
            'gmp_init / gmp_export',
        )] = function_exists('gmp_init') && function_exists('gmp_export');
        $checks[sprintf(
            (string) lang('Installer.checkRuntimeDependency'),
            'chillerlan/php-qrcode',
        )] = $this->classesAvailable([
            \chillerlan\QRCode\QROptions::class,
            \chillerlan\QRCode\QRCode::class,
            \chillerlan\QRCode\Output\QRMarkupSVG::class,
        ]);
        $checks[sprintf(
            (string) lang('Installer.checkRuntimeDependency'),
            'ezyang/htmlpurifier',
        )] = class_exists(\HTMLPurifier::class);
        $checks[(string) lang('Installer.checkWritable')] = is_dir(WRITEPATH)
            && is_writable(WRITEPATH);
        $checks[(string) lang('Installer.checkConfigWritable')] = is_dir(APPPATH . 'Config')
            && is_writable(APPPATH . 'Config');

        return $checks;
    }

    /** @param array<string, bool> $checks */
    public function passes(array $checks): bool
    {
        return !in_array(false, $checks, true);
    }

    /** @param list<class-string> $classes */
    private function classesAvailable(array $classes): bool
    {
        try {
            foreach ($classes as $class) {
                if (!class_exists($class)) {
                    return false;
                }
            }
        } catch (\Throwable) {
            return false;
        }

        return true;
    }
}
