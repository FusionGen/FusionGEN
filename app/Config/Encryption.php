<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use RuntimeException;

/** Loads the realm-credential encryption key from the ignored connection configuration. */
final class Encryption extends BaseConfig
{
    public string $key = '';
    /** @var list<string>|string */
    public array|string $previousKeys = [];
    public string $driver = 'OpenSSL';
    public int $blockSize = 32;
    public string $digest = 'SHA512';
    public bool $rawData = true;
    public string $encryptKeyInfo = 'fusiongen-realm-encryption';
    public string $authKeyInfo = 'fusiongen-realm-authentication';
    public string $cipher = 'AES-256-CTR';

    public function __construct()
    {
        parent::__construct();

        $path = APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'connections.php';
        if (!is_file($path)) {
            return;
        }

        $configuration = \FusionGen\Configuration\EncryptedConnectionConfiguration::read($path);
        $encryption = is_array($configuration) ? ($configuration['encryption'] ?? null) : null;
        if (!is_array($encryption)) {
            return;
        }

        $this->key = $this->decodeKey($encryption['key'] ?? '');
        $previous = $encryption['previous_keys'] ?? [];
        if (!is_array($previous)) {
            throw new RuntimeException('connections.php contains invalid previous encryption keys.');
        }
        $this->previousKeys = array_map($this->decodeKey(...), $previous);
    }

    private function decodeKey(mixed $value): string
    {
        if (!is_string($value) || !str_starts_with($value, 'base64:')) {
            throw new RuntimeException('The realm encryption key in connections.php is invalid.');
        }

        $decoded = base64_decode(substr($value, 7), true);
        if (!is_string($decoded) || strlen($decoded) !== 32) {
            throw new RuntimeException('The realm encryption key must contain exactly 32 random bytes.');
        }

        return $decoded;
    }
}
