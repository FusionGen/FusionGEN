<?php

namespace FusionGen\Realms;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Http\NetworkEndpointPolicy;
use RuntimeException;
use Throwable;

/** Sends commands through the transport declared by the realm's emulator file. */
final class RealmConsoleClient
{
    private const MAX_COMMAND_BYTES = 8_192;

    public function __construct(
        private readonly BaseConnection $cms,
        private readonly RealmItemTemplateReader $items,
        private readonly RealmCredentialCipher $credentials,
        private readonly RealmConsoleTransport $transport,
    ) {
    }

    public function isConfigured(RealmDescriptor $realm): bool
    {
        try {
            $this->configuration($realm);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function probe(RealmDescriptor $realm): string
    {
        $configuration = $this->configuration($realm);

        return $this->transport->probe(
            EmulatorRegistry::for($realm->emulator)->console,
            $configuration['hostname'],
            $configuration['port'],
            $configuration['username'],
            $configuration['password'],
        );
    }

    public function sendCommand(RealmDescriptor $realm, string $command): string
    {
        $command = trim($command);
        $this->assertSafeCommand($command);

        $configuration = $this->configuration($realm);
        $definition = EmulatorRegistry::for($realm->emulator);

        try {
            return $this->transport->execute(
                $definition->console,
                $configuration['hostname'],
                $configuration['port'],
                $configuration['username'],
                $configuration['password'],
                $command,
            );
        } catch (Throwable $exception) {
            log_message('error', 'Console command failed for realm {realm}: {type}', [
                'realm' => $realm->id,
                'type' => get_debug_type($exception),
            ]);

            throw new RuntimeException('The realm console rejected the delivery command.', 0, $exception);
        }
    }

    public function deleteCharacter(RealmDescriptor $realm, int $guid): void
    {
        $definition = EmulatorRegistry::for($realm->emulator);
        $this->sendCommand(
            $realm,
            $definition->console->deleteCharacterCommand($guid),
        );
    }

    public function assertSafeCommand(string $command): void
    {
        $command = trim($command);
        if (
            $command === ''
            || strlen($command) > self::MAX_COMMAND_BYTES
            || preg_match('/[\x00-\x1F\x7F;]/', $command) === 1
            || preg_match('/(?:^|\s)\.?(?:account\s+set|server\s+(?:shutdown|restart|exit)|disable\s+(?:add|remove))(?:\s|$)/i', $command) === 1
        ) {
            throw new RuntimeException('The console command is unsafe or invalid.');
        }
    }

    /** @param list<int> $itemIds */
    public function sendItems(
        RealmDescriptor $realm,
        string $character,
        string $subject,
        string $body,
        array $itemIds,
    ): void {
        if ($itemIds === []) {
            throw new RuntimeException('An item delivery cannot be empty.');
        }
        $character = $this->characterName($character);
        $subject = $this->quotedText($subject, 120);
        $body = $this->quotedText($body, 500);
        $definition = EmulatorRegistry::for($realm->emulator);
        $attachments = $this->stackedAttachments($realm, $itemIds);

        foreach (array_chunk($attachments, $definition->console->attachmentsPerMail) as $mail) {
            $suffix = implode('', array_map(
                static fn (array $item): string => ' ' . $item['id'] . ':' . $item['count'],
                $mail,
            ));
            $this->sendCommand(
                $realm,
                $definition->console->itemDeliveryCommand
                    . ' '
                    . $character
                    . ' "'
                    . $subject
                    . '" "'
                    . $body
                    . '"'
                    . $suffix,
            );
        }
    }

    public function sendMail(
        RealmDescriptor $realm,
        string $character,
        string $subject,
        string $body,
    ): void {
        $definition = EmulatorRegistry::for($realm->emulator);
        $this->sendCommand(
            $realm,
            $definition->console->mailDeliveryCommand
                . ' '
                . $this->characterName($character)
                . ' "'
                . $this->quotedText($subject, 120)
                . '" "'
                . $this->quotedText($body, 500)
                . '"',
        );
    }

    /** @param list<int> $itemIds
     *  @return list<array{id: int, count: int}>
     */
    private function stackedAttachments(RealmDescriptor $realm, array $itemIds): array
    {
        $totals = [];
        foreach ($itemIds as $itemId) {
            if ($itemId <= 0) {
                throw new RuntimeException('An item delivery contains an invalid item ID.');
            }
            $totals[$itemId] = ($totals[$itemId] ?? 0) + 1;
        }

        $attachments = [];
        foreach ($totals as $itemId => $total) {
            $template = $this->items->item($realm, (int) $itemId);
            if ($template === null) {
                throw new RuntimeException('An item no longer exists in the realm database.');
            }
            $maximum = max(1, (int) ($template['stackable'] ?? 1));
            while ($total > 0) {
                $count = min($total, $maximum);
                $attachments[] = ['id' => (int) $itemId, 'count' => $count];
                $total -= $count;
            }
        }

        return $attachments;
    }

    /** @return array{hostname: string, port: int, username: string, password: string} */
    private function configuration(RealmDescriptor $realm): array
    {
        $row = $this->cms->table('realms')
            ->select('hostname, console_port, console_username, console_password')
            ->where('id', $realm->id)
            ->limit(1)
            ->get()
            ->getRowArray();
        if (!is_array($row)) {
            throw new RuntimeException('The realm console configuration is unavailable.');
        }

        $hostname = trim((string) ($row['hostname'] ?? ''));
        $port = filter_var($row['console_port'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 65_535],
        ]);
        $username = trim($this->credentials->decryptField($row, $realm->id, 'console_username'));
        $password = $this->credentials->decrypt(
            is_string($row['console_password'] ?? null) ? $row['console_password'] : null,
            $realm->id,
            'console_password',
        );
        if (
            !NetworkEndpointPolicy::isValidHostname($hostname)
            || $port === false
            || $username === ''
            || $password === ''
        ) {
            throw new RuntimeException('The realm console configuration is incomplete or invalid.');
        }

        return [
            'hostname' => $hostname,
            'port' => $port,
            'username' => $username,
            'password' => $password,
        ];
    }

    private function characterName(string $name): string
    {
        $name = trim($name);
        if (preg_match('/^[\p{L}\'-]{2,24}$/u', $name) !== 1) {
            throw new RuntimeException('The character name cannot be used safely by the realm console.');
        }

        return $name;
    }

    private function quotedText(string $value, int $maximum): string
    {
        $value = trim($value);
        if (
            $value === ''
            || mb_strlen($value) > $maximum
            || preg_match('/["\\\\\r\n\x00-\x1F\x7F]/u', $value) === 1
        ) {
            throw new RuntimeException('The configured ingame-mail text is unsafe or invalid.');
        }

        return $value;
    }
}
