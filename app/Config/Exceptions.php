<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Debug\ExceptionHandler;
use CodeIgniter\Debug\ExceptionHandlerInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LogLevel;
use Throwable;

class Exceptions extends BaseConfig
{
    public bool $log = true;
    public bool $logDeprecations = true;
    public string $deprecationLogLevel = LogLevel::WARNING;
    /** Expected missing public resources are handled by the translated 404 page. */
    public array $ignoreCodes = [ResponseInterface::HTTP_NOT_FOUND];
    public string $errorViewPath = APPPATH . 'Views/errors';
    public array $sensitiveDataInTrace = [
        'admin_pin',
        'authorization',
        'cf-turnstile-response',
        'code',
        'console_password',
        'cookie',
        'current_password',
        'fusion-captcha-response',
        'g-recaptcha-response',
        'key',
        'new_password',
        'new_password_confirm',
        'password',
        'pin',
        'recaptcha_secret_key',
        'recoverykey',
        'secret',
        'SMTPPass',
        'token',
        'totp_master_secret',
        'turnstile_secret_key',
        'validator',
        'validatorHash',
    ];

    public function __construct()
    {
        parent::__construct();

        // Trace arguments can contain credentials and CI4 4.7.4 cannot safely
        // mask readonly objects such as enums. Omitting arguments prevents
        // both accidental disclosure and a secondary exception-handler crash.
        @ini_set('zend.exception_ignore_args', '1');
        if (filter_var(ini_get('zend.exception_ignore_args'), FILTER_VALIDATE_BOOL)) {
            $this->sensitiveDataInTrace = [];
        }
    }

    public function handler(int $statusCode, Throwable $exception): ExceptionHandlerInterface
    {
        return new ExceptionHandler($this);
    }
}
