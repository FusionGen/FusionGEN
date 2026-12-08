<?php

namespace Modules\Store\Services;

use FusionGen\Realms\RealmConsoleClient;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmRegistry;
use RuntimeException;
use Throwable;

/** Delivers a charged order through its realm-specific SOAP or database action. */
final class StoreDeliveryService
{
    public function __construct(
        private readonly RealmConsoleClient $console,
        private readonly StoreQueryExecutor $queries,
        private readonly RealmRegistry $realms,
        private readonly array $configuration,
    ) {
    }

    /** @param list<array<string, mixed>> $cart
     *  @return list<array<string, mixed>>
     */
    public function deliver(int $accountId, string $accountName, array $cart): array
    {
        $log = [];
        try {
            foreach ($cart as $line) {
                if ($line['type'] === 'query') {
                    $realm = $this->realm((int) $line['realm_id']);
                    $this->queries->execute(
                        (string) $line['query'],
                        (string) $line['query_database'],
                        $accountId,
                        isset($line['character_id']) ? (int) $line['character_id'] : null,
                        $realm,
                    );
                    $log[] = $this->logLine($line, 'delivered');
                }
                if ($line['type'] === 'command') {
                    $realm = $this->realm((int) $line['realm_id']);
                    foreach (preg_split('/\r\n|\r|\n/', (string) $line['command']) ?: [] as $command) {
                        $command = trim($command);
                        if ($command === '') {
                            continue;
                        }
                        $replacements = ['{ACCOUNT}' => $this->commandToken($accountName)];
                        if (str_contains($command, '{CHARACTER}')) {
                            $replacements['{CHARACTER}'] = $this->commandToken((string) ($line['character_name'] ?? ''));
                        }
                        $command = strtr($command, $replacements);
                        if (preg_match('/\{[A-Z_]+\}/', $command) === 1) {
                            throw new RuntimeException('The configured command has an unknown placeholder.');
                        }
                        $this->console->sendCommand($realm, $command);
                    }
                    $log[] = $this->logLine($line, 'delivered');
                }
            }

            $itemBatches = [];
            foreach ($cart as $line) {
                if ($line['type'] !== 'item') {
                    continue;
                }
                $key = $line['realm_id'] . ':' . $line['character_id'];
                $itemBatches[$key] ??= [
                    'realm_id' => (int) $line['realm_id'],
                    'character_name' => (string) $line['character_name'],
                    'item_ids' => [],
                    'line_ids' => [],
                ];
                array_push($itemBatches[$key]['item_ids'], ...$line['delivery_item_ids']);
                $itemBatches[$key]['line_ids'][] = (int) $line['id'];
            }
            foreach ($itemBatches as $batch) {
                $this->console->sendItems(
                    $this->realm($batch['realm_id']),
                    $batch['character_name'],
                    (string) $this->configuration['delivery_subject'],
                    (string) $this->configuration['delivery_body'],
                    $batch['item_ids'],
                );
                foreach ($batch['line_ids'] as $lineId) {
                    $log[] = ['item_id' => $lineId, 'status' => 'delivered'];
                }
            }

            return $log;
        } catch (Throwable $exception) {
            throw new StoreDeliveryException('Store delivery failed.', $log, $exception);
        }
    }

    /** @param array<string, mixed> $line
     *  @return array{item_id: int, status: string}
     */
    private function logLine(array $line, string $status): array
    {
        return ['item_id' => (int) $line['id'], 'status' => $status];
    }

    private function realm(int $id): RealmDescriptor
    {
        return $this->realms->find($id) ?? throw new RuntimeException('The store realm no longer exists.');
    }

    private function commandToken(string $value): string
    {
        $value = trim($value);
        if ($value === '' || preg_match('/^[\p{L}\p{N}_\'-]{1,32}$/u', $value) !== 1) {
            throw new RuntimeException('A command placeholder value is unsafe.');
        }

        return $value;
    }
}
