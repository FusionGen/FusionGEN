<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use FusionGen\Http\RequestBaseUrlDetector;

class App extends BaseConfig
{
    /**
     * CI4 requires an absolute URL while booting CLI commands. Web requests
     * replace this fallback with the installed canonical URL or a trusted
     * installer/server authority.
     */
    public string $baseURL = 'http://localhost/';
    public array $allowedHostnames = [];
    public string $indexPage = '';
    public string $uriProtocol = 'REQUEST_URI';
    public string $permittedURIChars = 'a-z 0-9~%.:_\\-';
    public string $defaultLocale = 'en';
    public bool $negotiateLocale = false;
    public array $supportedLocales = ['en', 'fr', 'es', 'ro', 'de'];
    public string $appTimezone = 'UTC';
    public string $charset = 'UTF-8';
    public bool $forceGlobalSecureRequests = ENVIRONMENT === 'production';
    public array $proxyIPs = [];
    public bool $CSPEnabled = true;

    public function __construct()
    {
        parent::__construct();

        $configuredBaseUrl = env('app.baseURL');
        if (is_string($configuredBaseUrl) && trim($configuredBaseUrl) !== '') {
            return;
        }

        $detector = new RequestBaseUrlDetector();
        $localBaseUrl = $this->localBaseUrl();
        $installationComplete = is_file(
            WRITEPATH . 'install' . DIRECTORY_SEPARATOR . 'installed.lock',
        );
        $useRequestAuthority = $localBaseUrl === null
            || ($localBaseUrl === '' && !$installationComplete);
        $detected = $useRequestAuthority
            ? $detector->detect($_SERVER)
            : $detector->fromConfigured($localBaseUrl);
        if ($installationComplete && $detected === null) {
            $detected = $detector->detectTrusted($_SERVER);
        }
        if ($detected === null) {
            return;
        }

        $this->baseURL = $detected['baseURL'];
        $this->allowedHostnames = array_values(array_unique([
            ...$this->allowedHostnames,
            $detected['hostname'],
        ]));
    }

    private function localBaseUrl(): ?string
    {
        $path = APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'fusion.php';
        if (!is_file($path) || is_link($path)) {
            return null;
        }

        /** @var mixed $configuration */
        $configuration = (static fn (string $file): mixed => require $file)($path);
        if (!is_array($configuration)) {
            return '';
        }

        $baseUrl = $configuration['base_url'] ?? '';

        return is_string($baseUrl) ? trim($baseUrl) : '';
    }
}
