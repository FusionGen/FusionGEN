<?php

namespace FusionGen\Wow;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\HTTP\CURLRequest;
use RuntimeException;
use Throwable;

/** Fetches bounded item metadata from supported Wowhead XML endpoints. */
final class WowheadItemDataClient
{
    private const MAX_BODY_BYTES = 2_000_000;
    private const ALLOWED_PATHS = ['/', '/classic/', '/tbc/', '/wotlk/', '/cata/', '/mop-classic/', '/forever/'];

    /** @var array<int, string> */
    private const EXPANSION_PATHS = [
        0 => '/classic/',
        1 => '/tbc/',
        2 => '/wotlk/',
        3 => '/cata/',
        4 => '/mop-classic/',
        5 => '/',
        6 => '/',
        7 => '/',
        8 => '/',
        9 => '/',
        10 => '/',
        11 => '/',
        ItemDataEdition::FOREVER => '/forever/',
    ];

    public function __construct(
        private readonly CURLRequest $http,
        private readonly string $baseUrl,
        private readonly ?CacheInterface $cache = null,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function fetch(int $itemId, ?int $expansion = null): ?array
    {
        if (
            $itemId <= 0
            || $itemId > 4_294_967_295
            || ($expansion !== null && !ItemDataEdition::supported($expansion))
        ) {
            return null;
        }
        if (!$this->mayRequest()) {
            return null;
        }

        try {
            $response = $this->http->get($this->endpoint($itemId, $expansion), [
                'timeout' => 10,
                'connect_timeout' => 5,
                'http_errors' => false,
                'allow_redirects' => false,
                'verify' => true,
                'headers' => [
                    'Accept' => 'application/xml, text/xml;q=0.9',
                    'User-Agent' => 'FusionGen/CI4 item data client',
                ],
            ]);
        } catch (Throwable) {
            return null;
        }

        $body = $response->getBody();
        if (
            $response->getStatusCode() !== 200
            || !$this->isXml($response->getHeaderLine('Content-Type'))
            || !$this->validContentLength($response->getHeaderLine('Content-Length'))
            || $body === ''
            || strlen($body) > self::MAX_BODY_BYTES
            || stripos($body, '<!DOCTYPE') !== false
            || stripos($body, '<!ENTITY') !== false
        ) {
            return null;
        }

        return $this->parse($body, $itemId);
    }

    /** @return array<string, mixed>|null */
    private function parse(string $body, int $itemId): ?array
    {
        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string(
            $body,
            \SimpleXMLElement::class,
            LIBXML_NONET | LIBXML_NOCDATA | LIBXML_COMPACT,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if ($xml === false || !isset($xml->item) || isset($xml->error)) {
            return null;
        }

        $item = $xml->item;
        if ($this->attribute($item, 'id', 4_294_967_295) !== $itemId) {
            return null;
        }
        $name = html_entity_decode(
            strip_tags((string) ($item->name ?? '')),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8',
        );
        $name = $this->boundedText($name, 255);
        $icon = trim((string) ($item->icon ?? ''));
        $html = (string) ($item->htmlTooltip ?? '');
        if ($name === '' || preg_match('/^[A-Za-z0-9_-]{1,255}$/', $icon) !== 1) {
            return null;
        }

        return [
            'entry' => $itemId,
            'name' => $name,
            'displayid' => $this->attribute($item->icon ?? null, 'displayId', 4_294_967_295),
            'icon' => $icon,
            'Quality' => $this->attribute($item->quality ?? null, 'id', 10),
            'class' => $this->attribute($item->class ?? null, 'id', 255),
            'subclass' => $this->attribute($item->subclass ?? null, 'id', 255),
            'ItemLevel' => $this->number((string) ($item->level ?? ''), 65_535),
            'InventoryType' => $this->attribute($item->inventorySlot ?? null, 'id', 255),
            'stackable' => $this->stackSize($html),
            'htmlTooltip' => $this->safeTooltipText($html),
        ];
    }

    private function endpoint(int $itemId, ?int $expansion): string
    {
        $parts = parse_url($this->baseUrl);
        $path = is_array($parts) ? ($parts['path'] ?? '/') : null;
        if (
            !is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || strtolower((string) ($parts['host'] ?? '')) !== 'www.wowhead.com'
            || !is_string($path)
            || !in_array($path, self::ALLOWED_PATHS, true)
            || isset($parts['port'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
        ) {
            throw new RuntimeException('The configured item-data endpoint is not allowed.');
        }

        if ($expansion !== null && !array_key_exists($expansion, self::EXPANSION_PATHS)) {
            throw new RuntimeException('The requested item-data expansion is not supported.');
        }
        $selectedPath = $expansion === null ? $path : self::EXPANSION_PATHS[$expansion];

        return 'https://www.wowhead.com' . rtrim($selectedPath, '/') . '/item=' . $itemId . '&xml';
    }

    private function attribute(mixed $node, string $name, int $maximum): int
    {
        if (!$node instanceof \SimpleXMLElement) {
            return 0;
        }

        return $this->number((string) ($node[$name] ?? ''), $maximum);
    }

    private function number(string $value, int $maximum): int
    {
        return ctype_digit($value) && (int) $value <= $maximum ? (int) $value : 0;
    }

    private function stackSize(string $html): int
    {
        if (preg_match('/whtt-maxstack[^>]*>[^0-9]{0,32}([0-9]{1,10})/i', $html, $match) !== 1) {
            return 1;
        }

        return max(1, min((int) $match[1], 4_294_967_295));
    }

    private function safeTooltipText(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        return $this->boundedText($text, 1_000_000);
    }

    private function boundedText(string $value, int $maximum): string
    {
        return mb_substr(trim($value), 0, $maximum, 'UTF-8');
    }

    private function isXml(string $value): bool
    {
        $type = strtolower(trim(explode(';', $value, 2)[0]));

        return in_array($type, ['application/xml', 'text/xml'], true);
    }

    private function validContentLength(string $value): bool
    {
        $value = trim($value);

        return $value === ''
            || (ctype_digit($value) && (int) $value <= self::MAX_BODY_BYTES);
    }

    private function mayRequest(): bool
    {
        if ($this->cache === null) {
            return true;
        }

        $key = 'items_api_rate_' . gmdate('YmdHi');
        $requests = $this->cache->increment($key);
        if ($requests === false) {
            $this->cache->save($key, 1, 120);
            $requests = 1;
        } elseif ($requests === 1) {
            $this->cache->save($key, 1, 120);
        }

        return $requests <= 120;
    }
}
