<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use FusionGen\Http\NetworkEndpointPolicy;
use RuntimeException;

/** SMTP transport settings stored separately from public CMS settings. */
class MailSettings extends BaseConfig
{
    public bool $useOwnSmtpSettings = false;
    public bool $debug = false;
    public string $sender = '';
    public string $protocol = 'smtp';
    public string $host = '';
    public string $username = '';
    public string $password = '';
    public int $port = 25;
    public string $crypto = 'tls';

    public function __construct()
    {
        parent::__construct();
        $path = APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'mail.php';
        if (!is_file($path)) {
            return;
        }

        $mail = require $path;
        if (!is_array($mail)) {
            throw new RuntimeException('mail.php is invalid.');
        }

        $this->useOwnSmtpSettings = $this->boolean($mail, 'use_own_smtp_settings', $this->useOwnSmtpSettings);
        $this->debug = $this->boolean($mail, 'debug', $this->debug);
        $this->sender = $this->string($mail, 'sender', $this->sender);
        $this->protocol = $this->choice($mail, 'protocol', $this->protocol, ['mail', 'sendmail', 'smtp']);
        $this->host = $this->string($mail, 'host', $this->host);
        $this->username = $this->string($mail, 'username', $this->username);
        $this->password = $this->string($mail, 'password', $this->password);
        $this->port = $this->integer($mail, 'port', $this->port, 1, 65535);
        $this->crypto = $this->choice($mail, 'crypto', $this->crypto, ['', 'tls', 'ssl']);
        if (
            $this->useOwnSmtpSettings
            && $this->protocol === 'smtp'
            && !NetworkEndpointPolicy::isValidHostname($this->host)
        ) {
            throw new RuntimeException('mail.php contains an invalid SMTP host value.');
        }
    }

    /** @param array<string, mixed> $values */
    private function boolean(array $values, string $key, bool $default): bool
    {
        $value = $values[$key] ?? $default;
        if (!is_bool($value)) {
            throw new RuntimeException('mail.php contains an invalid ' . $key . ' value.');
        }

        return $value;
    }

    /** @param array<string, mixed> $values */
    private function string(array $values, string $key, string $default): string
    {
        $value = $values[$key] ?? $default;
        if (!is_string($value)) {
            throw new RuntimeException('mail.php contains an invalid ' . $key . ' value.');
        }

        return $value;
    }

    /** @param array<string, mixed> $values
     *  @param list<string> $allowed
     */
    private function choice(array $values, string $key, string $default, array $allowed): string
    {
        $value = $this->string($values, $key, $default);
        if (!in_array($value, $allowed, true)) {
            throw new RuntimeException('mail.php contains an invalid ' . $key . ' value.');
        }

        return $value;
    }

    /** @param array<string, mixed> $values */
    private function integer(array $values, string $key, int $default, int $minimum, int $maximum): int
    {
        $value = $values[$key] ?? $default;
        if (!is_int($value) || $value < $minimum || $value > $maximum) {
            throw new RuntimeException('mail.php contains an invalid ' . $key . ' value.');
        }

        return $value;
    }
}
