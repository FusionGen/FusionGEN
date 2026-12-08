<?php

namespace FusionGen\Realms;

use FusionGen\Emulators\EmulatorConsoleDefinition;
use FusionGen\Http\NetworkEndpointPolicy;
use RuntimeException;
use SoapClient;
use SoapParam;
use Throwable;

/** Executes bounded commands through the transport selected by one emulator definition. */
final class RealmConsoleTransport
{
    private const CONNECT_TIMEOUT = 5;
    private const RESPONSE_TIMEOUT = 10;
    private const MAX_RESPONSE_BYTES = 65_536;

    public function probe(
        EmulatorConsoleDefinition $definition,
        string $hostname,
        int $port,
        string $username,
        string $password,
    ): string {
        $response = $this->execute(
            $definition,
            $hostname,
            $port,
            $username,
            $password,
            $definition->healthCheckCommand,
        );
        if (trim($response) === '') {
            throw new RuntimeException('The realm console returned an empty health-check response.');
        }

        return $response;
    }

    public function execute(
        EmulatorConsoleDefinition $definition,
        string $hostname,
        int $port,
        string $username,
        string $password,
        string $command,
    ): string {
        $this->assertConnection($hostname, $port, $username, $password);

        return match ($definition->transport) {
            'soap' => $this->soap($definition, $hostname, $port, $username, $password, $command),
            'ra' => $this->remoteAccess($hostname, $port, $username, $password, $command),
            default => throw new RuntimeException('The emulator console transport is unsupported.'),
        };
    }

    private function soap(
        EmulatorConsoleDefinition $definition,
        string $hostname,
        int $port,
        string $username,
        string $password,
        string $command,
    ): string {
        if (!class_exists(SoapClient::class)) {
            throw new RuntimeException('The PHP SOAP extension is unavailable.');
        }
        $context = stream_context_create([
            'http' => [
                'timeout' => self::RESPONSE_TIMEOUT,
                'ignore_errors' => true,
            ],
        ]);
        $client = new SoapClient(null, [
            'location' => 'http://' . $this->urlHost($hostname) . ':' . $port,
            'uri' => $definition->uri,
            'login' => $username,
            'password' => $password,
            'connection_timeout' => self::CONNECT_TIMEOUT,
            'exceptions' => true,
            'trace' => false,
            'stream_context' => $context,
        ]);

        try {
            $response = $client->executeCommand(new SoapParam($command, 'command'));
        } catch (Throwable $exception) {
            throw new RuntimeException('The SOAP console rejected the command or connection.', 0, $exception);
        }

        return is_scalar($response) ? substr((string) $response, 0, self::MAX_RESPONSE_BYTES) : '';
    }

    private function remoteAccess(
        string $hostname,
        int $port,
        string $username,
        string $password,
        string $command,
    ): string {
        $socket = @stream_socket_client(
            'tcp://' . $this->urlHost($hostname) . ':' . $port,
            $errorCode,
            $errorMessage,
            self::CONNECT_TIMEOUT,
            STREAM_CLIENT_CONNECT,
        );
        if (!is_resource($socket)) {
            throw new RuntimeException('The RA console connection could not be established.');
        }

        try {
            stream_set_timeout($socket, self::RESPONSE_TIMEOUT);
            $this->readUntil($socket, '/(?:login|username)\s*:/i');
            $this->writeLine($socket, $username);
            $this->readUntil($socket, '/password\s*:/i');
            $this->writeLine($socket, $password);
            $authenticated = $this->readUntil($socket, '/(?:>|#)\s*$/m');
            if (preg_match('/(?:invalid|denied|failed)/i', $authenticated) === 1) {
                throw new RuntimeException('The RA console authentication failed.');
            }
            $this->writeLine($socket, $command);

            return $this->readUntil($socket, '/(?:>|#)\s*$/m');
        } finally {
            fclose($socket);
        }
    }

    /** @param resource $socket */
    private function readUntil($socket, string $pattern): string
    {
        $buffer = '';
        while (strlen($buffer) < self::MAX_RESPONSE_BYTES && !feof($socket)) {
            $chunk = fread($socket, 1_024);
            if ($chunk === false) {
                throw new RuntimeException('The realm console response could not be read.');
            }
            $buffer .= $chunk;
            if (preg_match($pattern, $buffer) === 1) {
                return $buffer;
            }
            $metadata = stream_get_meta_data($socket);
            if (($metadata['timed_out'] ?? false) === true) {
                break;
            }
        }

        throw new RuntimeException('The realm console response timed out or was invalid.');
    }

    /** @param resource $socket */
    private function writeLine($socket, string $value): void
    {
        if (fwrite($socket, $value . "\r\n") === false) {
            throw new RuntimeException('The realm console request could not be written.');
        }
    }

    private function assertConnection(string $hostname, int $port, string $username, string $password): void
    {
        if (
            !NetworkEndpointPolicy::isValidHostname($hostname)
            || $port < 1
            || $port > 65_535
            || $username === ''
            || $password === ''
            || strlen($username) > 128
            || strlen($password) > 255
            || preg_match('/[\x00-\x1F\x7F]/', $username . $password) === 1
        ) {
            throw new RuntimeException('The realm console configuration is incomplete or invalid.');
        }
    }

    private function urlHost(string $hostname): string
    {
        return filter_var($hostname, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false
            ? '[' . $hostname . ']'
            : $hostname;
    }
}
