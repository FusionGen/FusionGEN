<?php

namespace Modules\Store\Services;

use FusionGen\Realms\RealmConsoleClient;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmRegistry;
use FusionGen\Realms\RealmStatusReader;
use InvalidArgumentException;
use Modules\Store\Infrastructure\StoreCatalogRepository;
use Modules\Store\Infrastructure\StoreCharacterReader;
use Modules\Store\Infrastructure\StoreOrderRepository;
use RuntimeException;
use Throwable;

final class StoreService
{
    public function __construct(
        private readonly StoreCatalogRepository $catalogue,
        private readonly StoreCharacterReader $characters,
        private readonly StoreOrderRepository $orders,
        private readonly StoreDeliveryService $delivery,
        private readonly RealmRegistry $realms,
        private readonly RealmStatusReader $realmStatus,
        private readonly RealmConsoleClient $console,
        private readonly array $configuration,
    ) {
    }

    /** @return array{realms: list<array<string, mixed>>, points: array{vp: int, dp: int}} */
    public function storefront(int $accountId): array
    {
        $itemsByRealm = [];
        foreach ($this->catalogue->catalogue($this->configurationInt('catalog_cache_seconds', 3_600)) as $item) {
            if (!$this->enabledProduct($item)) {
                continue;
            }
            $itemsByRealm[$item['realm_id']][] = $this->publicItem($item);
        }

        $realms = [];
        foreach ($this->realms->all() as $realm) {
            $items = $itemsByRealm[$realm->id] ?? [];
            if ($items === []) {
                continue;
            }
            $categories = [];
            $ungrouped = [];
            foreach ($items as $item) {
                if ($item['group_id'] <= 0) {
                    $ungrouped[] = $item;
                    continue;
                }

                $categoryId = $item['category_id'];
                $categories[$categoryId] ??= [
                    'id' => $categoryId,
                    'title' => $item['category_title'],
                    'icon' => $item['category_icon'],
                    'groups' => [],
                    'items' => [],
                ];
                if ($item['group_id'] === $categoryId) {
                    $categories[$categoryId]['items'][] = $item;

                    continue;
                }
                $categories[$categoryId]['groups'][$item['group_id']] ??= [
                    'id' => $item['group_id'],
                    'title' => $item['group_title'],
                    'icon' => $item['group_icon'],
                    'items' => [],
                ];
                $categories[$categoryId]['groups'][$item['group_id']]['items'][] = $item;
            }
            foreach ($categories as &$category) {
                $category['groups'] = array_values($category['groups']);
            }
            unset($category);
            $realms[] = [
                'id' => $realm->id,
                'name' => $realm->name,
                'categories' => array_values($categories),
                'items' => $ungrouped,
            ];
        }

        return ['realms' => $realms, 'points' => $this->orders->points($accountId)];
    }

    /** @param list<array{id: int, currency: string}> $cart
     *  @return array{lines: list<array<string, mixed>>, vp: int, dp: int, count: int}
     */
    public function preview(int $accountId, array $cart): array
    {
        $resolved = $this->resolve($accountId, $cart, [], false);
        $characters = [];
        foreach ($resolved['realms'] as $realmId => $realm) {
            $characters[$realmId] = $this->characters->forAccount($realm, $accountId);
        }
        $lines = [];
        foreach ($resolved['lines'] as $index => $line) {
            $lines[] = [
                'index' => $index,
                'name' => $line['name'],
                'realm_name' => $resolved['realms'][$line['realm_id']]->name,
                'currency' => $line['currency'],
                'price' => $line['currency'] === 'free'
                    ? 0
                    : $line[$line['currency'] . '_price'],
                'needs_character' => $this->needsCharacter($line),
                'characters' => $characters[$line['realm_id']],
            ];
        }
        $points = $this->orders->points($accountId);
        if ($points['vp'] < $resolved['vp'] || $points['dp'] < $resolved['dp']) {
            throw new InsufficientPointsException();
        }

        return ['lines' => $lines, 'vp' => $resolved['vp'], 'dp' => $resolved['dp'], 'count' => count($lines)];
    }

    /** @param list<array{id: int, currency: string}> $cart
     *  @param array<int, int> $selectedCharacters
     */
    public function purchase(
        int $accountId,
        string $accountName,
        string $reference,
        array $cart,
        array $selectedCharacters,
    ): int {
        if (
            $accountId <= 0
            || trim($accountName) === ''
            || preg_match('/^[a-f0-9]{64}$/D', $reference) !== 1
        ) {
            throw new InvalidArgumentException('INVALID_CART');
        }
        foreach ($selectedCharacters as $index => $guid) {
            if (!is_int($index) || $index < 0 || !is_int($guid) || $guid <= 0) {
                throw new InvalidArgumentException('INVALID_CHARACTER');
            }
        }
        $resolved = $this->resolve($accountId, $cart, $selectedCharacters, true);
        foreach ($resolved['realms'] as $realmId => $realm) {
            if (!$this->realmStatus->isOnline($realm)) {
                throw new RuntimeException('REALM_OFFLINE');
            }
            $needsConsole = array_filter(
                $resolved['lines'],
                static fn (array $line): bool => $line['realm_id'] === $realmId
                    && in_array($line['type'], ['item', 'command'], true),
            ) !== [];
            if ($needsConsole && !$this->console->isConfigured($realm)) {
                throw new RuntimeException('CONSOLE_UNAVAILABLE');
            }
        }

        $snapshot = array_map(static function (array $line): array {
            unset($line['query'], $line['command']);

            return $line;
        }, $resolved['lines']);
        try {
            $orderId = $this->orders->charge(
                $accountId,
                $accountName,
                $reference,
                $resolved['vp'],
                $resolved['dp'],
                $snapshot,
            );
        } catch (RuntimeException $exception) {
            if ($exception->getMessage() === 'INSUFFICIENT_POINTS') {
                throw new InsufficientPointsException(previous: $exception);
            }
            throw $exception;
        }
        if ($orderId === 0) {
            throw new RuntimeException('DUPLICATE_ORDER');
        }

        try {
            $log = $this->delivery->deliver($accountId, $accountName, $resolved['lines']);
        } catch (StoreDeliveryException $exception) {
            $reason = $exception->getPrevious()?->getMessage() ?: $exception->getMessage();
            try {
                $this->orders->failed($orderId, $exception->deliveryLog, $reason);
            } catch (Throwable $loggingFailure) {
                log_message('critical', 'Store order {order} delivery and failure logging both failed: {message}', [
                    'order' => $orderId,
                    'message' => $loggingFailure->getMessage(),
                ]);
            }
            throw $exception;
        }

        try {
            $this->orders->delivered($orderId, $log);
        } catch (Throwable $exception) {
            // Delivery already succeeded. Returning an error would invite the user to retry
            // and receive the items twice, so leave the order for administrative reconciliation.
            log_message('critical', 'Delivered store order {order} could not be finalized: {message}', [
                'order' => $orderId,
                'message' => $exception->getMessage(),
            ]);
        }

        return $orderId;
    }

    /** @param list<array{id: int, currency: string}> $cart
     *  @param array<int, int> $selectedCharacters
     *  @return array{lines: list<array<string, mixed>>, realms: array<int, RealmDescriptor>, vp: int, dp: int}
     */
    private function resolve(
        int $accountId,
        array $cart,
        array $selectedCharacters,
        bool $requireSelections,
    ): array {
        $maximum = $this->configurationInt('max_cart_items', 50);
        if ($accountId <= 0 || $cart === [] || count($cart) > $maximum) {
            throw new InvalidArgumentException('INVALID_CART');
        }
        foreach ($cart as $entry) {
            if (
                !is_array($entry)
                || !is_int($entry['id'] ?? null)
                || $entry['id'] <= 0
                || !is_string($entry['currency'] ?? null)
                || !in_array($entry['currency'], ['vp', 'dp', 'free'], true)
            ) {
                throw new InvalidArgumentException('INVALID_CART');
            }
        }
        $items = $this->catalogue->byIds(array_column($cart, 'id'));
        $lines = [];
        $realms = [];
        $vp = 0;
        $dp = 0;
        $selectionIndexes = [];
        foreach ($cart as $index => $entry) {
            $item = $items[$entry['id']] ?? null;
            if ($item === null || !$this->enabledProduct($item)) {
                throw new InvalidArgumentException('INVALID_ITEM');
            }
            $currency = $entry['currency'];
            $free = (int) $item['vp_price'] === 0 && (int) $item['dp_price'] === 0;
            if ($currency === 'free') {
                if (!$free) {
                    throw new InvalidArgumentException('INVALID_CART');
                }
                $price = 0;
            } else {
                $price = (int) $item[$currency . '_price'];
                if ($free || $price <= 0) {
                    throw new InvalidArgumentException('INVALID_CART');
                }
                if (($currency === 'vp' ? $vp : $dp) > PHP_INT_MAX - $price) {
                    throw new InvalidArgumentException('INVALID_CART');
                }
                if ($currency === 'vp') {
                    $vp += $price;
                } else {
                    $dp += $price;
                }
            }

            $realm = $realms[$item['realm_id']] ?? $this->realms->find($item['realm_id']);
            if (!$realm instanceof RealmDescriptor) {
                throw new InvalidArgumentException('INVALID_REALM');
            }
            $realms[$realm->id] = $realm;
            $item['currency'] = $currency;
            $item['delivery_item_ids'] = $this->deliveryItemIds($item);
            if ($requireSelections && $this->needsCharacter($item)) {
                $selectionIndexes[$index] = true;
                $guid = $selectedCharacters[$index] ?? 0;
                $character = $this->characters->owned($realm, $accountId, $guid);
                if ($character === null) {
                    throw new InvalidArgumentException('INVALID_CHARACTER');
                }
                if ($item['require_character_offline'] && $character['online']) {
                    throw new InvalidArgumentException('CHARACTER_ONLINE');
                }
                $item['character_id'] = $character['guid'];
                $item['character_name'] = $character['name'];
            }
            $lines[] = $item;
        }
        if ($requireSelections && array_diff_key($selectedCharacters, $selectionIndexes) !== []) {
            throw new InvalidArgumentException('INVALID_CHARACTER');
        }

        return ['lines' => $lines, 'realms' => $realms, 'vp' => $vp, 'dp' => $dp];
    }

    /** @param array<string, mixed> $item */
    private function enabledProduct(array $item): bool
    {
        return match ($item['type']) {
            'command' => (bool) ($this->configuration['allow_console_products'] ?? false),
            'query' => (bool) ($this->configuration['allow_query_products'] ?? false),
            default => true,
        };
    }

    /** @param array<string, mixed> $item */
    private function needsCharacter(array $item): bool
    {
        return $item['type'] === 'item'
            || ($item['type'] === 'command' && $item['command_need_character'])
            || ($item['type'] === 'query' && $item['query_need_character']);
    }

    /** @param array<string, mixed> $item
     *  @return list<int>
     */
    private function deliveryItemIds(array $item): array
    {
        if ($item['type'] !== 'item') {
            return [];
        }
        $value = (string) $item['item_ids'];
        if (preg_match('/^[1-9]\d{0,9}(?:,[1-9]\d{0,9}){0,49}$/', $value) !== 1) {
            throw new InvalidArgumentException('INVALID_ITEM');
        }

        return array_map('intval', explode(',', $value));
    }

    /** @param array<string, mixed> $item
     *  @return array<string, mixed>
     */
    private function publicItem(array $item): array
    {
        unset($item['query'], $item['command'], $item['query_database']);

        return $item;
    }

    private function configurationInt(string $key, int $default): int
    {
        $value = $this->configuration[$key] ?? $default;

        return is_int($value) ? $value : $default;
    }
}
