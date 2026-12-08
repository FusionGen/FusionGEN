<?php

namespace Modules\Store\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Identity\IdentityService;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\NavigationIconCatalog;
use FusionGen\Themes\ThemePageRenderer;
use InvalidArgumentException;
use JsonException;
use Modules\Store\Services\InsufficientPointsException;
use Modules\Store\Services\StoreDeliveryException;
use Modules\Store\Services\StoreService;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

final class StoreController extends Controller
{
    private const SESSION_PREFIX = 'fusiongen.store.checkout.';
    private const SESSION_INDEX = 'fusiongen.store.checkout.references';
    private const MAX_OPEN_CHECKOUTS = 10;

    private IdentityService $identity;
    private StoreService $store;
    private SmartyRenderer $renderer;
    private ThemePageRenderer $theme;
    /** @var array<string, mixed> */
    private array $configuration;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->identity = service('identity');
        $this->store = module_service('store', 'storeService');
        $this->renderer = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
        $this->configuration = require dirname(__DIR__)
            . DIRECTORY_SEPARATOR
            . 'Config'
            . DIRECTORY_SEPARATOR
            . 'Store.php';
        $this->response->setHeader('Cache-Control', 'no-store, private');
    }

    public function index(): ResponseInterface|string
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->redirect(site_url('login'));
        }
        try {
            $store = $this->store->storefront($principal->accountId);
            $store['realms'] = $this->presentRealms($store['realms']);
        } catch (Throwable $exception) {
            log_message('error', 'Store catalogue could not be loaded: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->response->setStatusCode(503)->setBody((string) lang('Store.unavailable'));
        }

        $content = $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'store.tpl', [
            'realms' => $store['realms'],
            'hasRealms' => $store['realms'] !== [],
            'groupFilters' => $this->groupFilters($store['realms']),
            'vp' => $store['points']['vp'],
            'dp' => $store['points']['dp'],
            'minimize' => (bool) ($this->configuration['minimize_groups_by_default'] ?? true),
            'checkoutUrl' => site_url('store/checkout'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'text' => $this->text([
                'title', 'intro', 'vp', 'dp', 'free', 'balance', 'buyVp', 'buyDp', 'cart', 'emptyCart', 'items',
                'checkout', 'remove', 'noItems', 'loading', 'requestFailed', 'show', 'hide', 'allRealms',
                'allItems', 'filterByName', 'categories', 'showAll', 'noMatchingItems', 'itemsCount', 'realm',
                'group', 'search',
            ]),
        ]);

        return $this->theme->render(
            $content,
            (string) lang('Store.title'),
            $this->request->getLocale(),
            styles: 'css/store.css',
            scripts: 'js/store.js',
        );
    }

    public function checkout(): ResponseInterface|string
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->error(401, 'authenticationRequired');
        }
        if (!$this->allowsRequest('preview', $principal->accountId, 'checkout_preview_rate_limit', 20)) {
            return $this->rateLimited();
        }
        $rawCart = (string) $this->request->getPost('cart');
        if (!$this->validateData(['cart' => $rawCart], ['cart' => 'required|max_length[20000]'])) {
            return $this->error(422, 'invalidCart');
        }
        try {
            $cart = $this->cart($rawCart);
            $preview = $this->store->preview($principal->accountId, $cart);
        } catch (InsufficientPointsException) {
            return $this->error(409, 'cannotAfford');
        } catch (InvalidArgumentException) {
            return $this->error(422, 'invalidCart');
        } catch (Throwable $exception) {
            log_message('error', 'Store checkout preview failed: {message}', ['message' => $exception->getMessage()]);

            return $this->error(503, 'unavailable');
        }

        $ttl = max(60, min((int) ($this->configuration['checkout_ttl_seconds'] ?? 600), 3_600));
        $reference = $this->storeCheckout($principal->accountId, $cart, $ttl);
        $this->response->setHeader('X-CSRF-Token', csrf_hash());

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'checkout.tpl', [
            'lines' => $preview['lines'],
            'count' => $preview['count'],
            'vp' => $preview['vp'],
            'dp' => $preview['dp'],
            'payUrl' => site_url('store/pay'),
            'reference' => $reference,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'text' => $this->text([
                'checkoutTitle', 'item', 'realm', 'price', 'character', 'selectCharacter', 'noCharacters',
                'total', 'confirmPurchase', 'cancel', 'vp', 'dp', 'free',
            ]),
        ]);
    }

    public function pay(): ResponseInterface|string
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->error(401, 'authenticationRequired');
        }
        if (!$this->allowsRequest('purchase', $principal->accountId, 'purchase_rate_limit', 10)) {
            return $this->rateLimited();
        }
        $reference = (string) $this->request->getPost('reference');
        if (!$this->validateData(['reference' => $reference], [
            'reference' => 'required|exact_length[64]|alpha_numeric',
        ])) {
            return $this->error(422, 'checkoutExpired');
        }
        $checkout = $this->consumeCheckout($reference, $principal->accountId);
        if ($checkout === null) {
            return $this->error(409, 'checkoutExpired');
        }
        $characters = $this->characters($this->request->getPost('character'));
        if ($characters === null) {
            return $this->error(422, 'invalidCharacter');
        }

        try {
            $orderId = $this->store->purchase(
                $principal->accountId,
                $principal->username,
                $reference,
                $checkout['cart'],
                $characters,
            );
        } catch (InsufficientPointsException) {
            return $this->error(409, 'cannotAfford');
        } catch (InvalidArgumentException $exception) {
            return $this->error(422, $this->validationMessage($exception->getMessage()));
        } catch (StoreDeliveryException $exception) {
            log_message('error', 'Charged store order delivery failed: {message}', [
                'message' => $exception->getMessage(),
            ]);
            $this->response->setHeader('X-Store-Order-Charged', '1');

            return $this->error(502, 'deliveryFailed');
        } catch (RuntimeException $exception) {
            $key = match ($exception->getMessage()) {
                'REALM_OFFLINE' => 'realmOffline',
                'CONSOLE_UNAVAILABLE' => 'consoleUnavailable',
                'DUPLICATE_ORDER' => 'checkoutExpired',
                default => 'unavailable',
            };

            return $this->error(409, $key);
        } catch (Throwable $exception) {
            log_message('error', 'Store purchase failed: {message}', ['message' => $exception->getMessage()]);

            return $this->error(503, 'unavailable');
        }

        $this->response->setHeader('X-CSRF-Token', csrf_hash());

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'success.tpl', [
            'orderId' => $orderId,
            'text' => $this->text(['successTitle', 'successMessage', 'orderNumber']),
        ]);
    }

    /** @return list<array{id: int, currency: string}> */
    private function cart(string $json): array
    {
        try {
            $decoded = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('INVALID_CART', previous: $exception);
        }
        if (!is_array($decoded) || !array_is_list($decoded)) {
            throw new InvalidArgumentException('INVALID_CART');
        }

        $cart = [];
        foreach ($decoded as $entry) {
            $input = [
                'id' => is_array($entry) ? (string) ($entry['id'] ?? '') : '',
                'currency' => is_array($entry) ? (string) ($entry['currency'] ?? $entry['type'] ?? '') : '',
            ];
            if (!$this->validateData($input, [
                'id' => 'required|is_natural_no_zero|max_length[10]',
                'currency' => 'required|in_list[vp,dp,free]',
            ])) {
                throw new InvalidArgumentException('INVALID_CART');
            }
            $cart[] = ['id' => (int) $input['id'], 'currency' => $input['currency']];
        }

        return $cart;
    }

    /** @return array<int, int>|null */
    private function characters(mixed $value): ?array
    {
        if ($value === null) {
            return [];
        }
        if (!is_array($value) || count($value) > 100) {
            return null;
        }
        $characters = [];
        foreach ($value as $index => $guid) {
            $input = ['index' => (string) $index, 'guid' => (string) $guid];
            if (!$this->validateData($input, [
                'index' => 'required|is_natural|max_length[3]',
                'guid' => 'required|is_natural_no_zero|max_length[20]',
            ])) {
                return null;
            }
            $characters[(int) $index] = (int) $guid;
        }

        return $characters;
    }

    private function validationMessage(string $reason): string
    {
        return match ($reason) {
            'INVALID_CHARACTER' => 'invalidCharacter',
            'CHARACTER_ONLINE' => 'characterOnline',
            default => 'invalidCart',
        };
    }

    private function error(int $status, string $key): ResponseInterface
    {
        $body = $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'failure.tpl', [
            'message' => (string) lang('Store.' . $key),
        ]);

        return $this->response
            ->setHeader('X-CSRF-Token', csrf_hash())
            ->setStatusCode($status)
            ->setBody($body);
    }

    private function allowsRequest(string $scope, int $accountId, string $configurationKey, int $default): bool
    {
        $capacity = max(1, min((int) ($this->configuration[$configurationKey] ?? $default), 300));
        $window = max(10, min((int) ($this->configuration['rate_limit_window_seconds'] ?? 60), 3_600));
        $key = 'store_' . $scope . '_' . hash(
            'sha256',
            $accountId . '|' . $this->request->getIPAddress(),
        );

        return service('throttler')->check($key, $capacity, $window);
    }

    private function rateLimited(): ResponseInterface
    {
        $retryAfter = max(1, (int) ceil(service('throttler')->getTokenTime()));

        return $this->error(429, 'rateLimited')->setHeader('Retry-After', (string) $retryAfter);
    }

    /**
     * @param list<string> $keys
     * @return array<string, string>
     */
    private function text(array $keys): array
    {
        return array_combine(
            $keys,
            array_map(static fn (string $key): string => (string) lang('Store.' . $key), $keys),
        );
    }

    /**
     * @param list<array<string, mixed>> $realms
     * @return list<array<string, mixed>>
     */
    private function presentRealms(array $realms): array
    {
        foreach ($realms as &$realm) {
            foreach ($realm['categories'] as &$category) {
                $category['icon'] = NavigationIconCatalog::normalize($category['icon'] ?? '');
                $category['iconClass'] = NavigationIconCatalog::cssClass($category['icon']);
                $category['items'] = array_map($this->presentItem(...), $category['items']);
                foreach ($category['groups'] as &$group) {
                    $group['icon'] = NavigationIconCatalog::normalize($group['icon'] ?? '');
                    $group['iconClass'] = NavigationIconCatalog::cssClass($group['icon']);
                    $group['items'] = array_map($this->presentItem(...), $group['items']);
                }
                unset($group);
            }
            unset($category);
            $realm['items'] = array_map($this->presentItem(...), $realm['items']);
        }
        unset($realm);

        return $realms;
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private function presentItem(array $item): array
    {
        $item['icon_url'] = 'https://icons.wowdb.com/retail/large/' . rawurlencode((string) $item['icon']) . '.jpg';
        $item['tooltip_url'] = $item['tooltip'] && ctype_digit((string) $item['item_ids'])
            ? site_url('tooltip/' . $item['realm_id'] . '/' . $item['item_ids'])
            : '';

        return $item;
    }

    /**
     * @param list<array<string, mixed>> $realms
     * @return list<array{value: string, title: string}>
     */
    private function groupFilters(array $realms): array
    {
        $filters = [];
        foreach ($realms as $realm) {
            foreach ($realm['categories'] as $category) {
                $categoryId = (int) ($category['id'] ?? 0);
                $categoryKey = 'category:' . $categoryId;
                if ($categoryId > 0 && !isset($filters[$categoryKey])) {
                    $filters[$categoryKey] = [
                        'value' => $categoryKey,
                        'title' => (string) ($category['title'] ?? ''),
                    ];
                }
                foreach ($category['groups'] as $group) {
                    $groupId = (int) ($group['id'] ?? 0);
                    $groupKey = 'group:' . $groupId;
                    if ($groupId > 0 && !isset($filters[$groupKey])) {
                        $filters[$groupKey] = [
                            'value' => $groupKey,
                            'title' => (string) ($category['title'] ?? '')
                                . ' — '
                                . (string) ($group['title'] ?? ''),
                        ];
                    }
                }
            }
        }

        return array_values($filters);
    }

    /** @param list<array{id: int, currency: string}> $cart */
    private function storeCheckout(int $accountId, array $cart, int $ttl): string
    {
        $session = service('session');
        $references = $this->checkoutReferences();
        $reference = bin2hex(random_bytes(32));
        $expires = time() + $ttl;
        $references[$reference] = $expires;
        $session->set(self::SESSION_PREFIX . $reference, [
            'account_id' => $accountId,
            'expires' => $expires,
            'cart' => $cart,
        ]);
        if (count($references) > self::MAX_OPEN_CHECKOUTS) {
            asort($references);
            foreach (array_slice(
                array_keys($references),
                0,
                count($references) - self::MAX_OPEN_CHECKOUTS,
            ) as $expiredReference) {
                unset($references[$expiredReference]);
                $session->remove(self::SESSION_PREFIX . $expiredReference);
            }
        }
        $session->set(self::SESSION_INDEX, $references);

        return $reference;
    }

    /** @return array{account_id: int, expires: int, cart: list<array{id: int, currency: string}>}|null */
    private function consumeCheckout(string $reference, int $accountId): ?array
    {
        $session = service('session');
        $references = $this->checkoutReferences();
        $checkout = $session->get(self::SESSION_PREFIX . $reference);
        $session->remove(self::SESSION_PREFIX . $reference);
        unset($references[$reference]);
        $session->set(self::SESSION_INDEX, $references);
        if (
            !is_array($checkout)
            || (int) ($checkout['account_id'] ?? 0) !== $accountId
            || (int) ($checkout['expires'] ?? 0) < time()
            || !is_array($checkout['cart'] ?? null)
        ) {
            return null;
        }

        return $checkout;
    }

    /** @return array<string, int> */
    private function checkoutReferences(): array
    {
        $session = service('session');
        $stored = $session->get(self::SESSION_INDEX);
        if (!is_array($stored)) {
            return [];
        }

        $references = [];
        $now = time();
        foreach ($stored as $reference => $expires) {
            if (
                is_string($reference)
                && preg_match('/^[a-f0-9]{64}$/D', $reference) === 1
                && is_int($expires)
                && $expires >= $now
            ) {
                $references[$reference] = $expires;

                continue;
            }
            if (is_string($reference) && preg_match('/^[a-f0-9]{64}$/D', $reference) === 1) {
                $session->remove(self::SESSION_PREFIX . $reference);
            }
        }

        return $references;
    }
}
