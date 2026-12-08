<?php

namespace Modules\Vote\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use Closure;
use RuntimeException;

final class CallbackRegistry
{
    /** @var array<string, CallbackProvider> */
    private array $providers = [];

    /** @var Closure(string): list<string> */
    private readonly Closure $resolver;

    /**
     * @param array<string, mixed> $definitions
     * @param (callable(string): list<string>)|null $resolver
     */
    public function __construct(
        array $definitions,
        private readonly CacheInterface $cache,
        ?callable $resolver = null,
        private readonly string $secretKey = '',
    ) {
        $this->resolver = $resolver === null
            ? self::resolveHost(...)
            : Closure::fromCallable($resolver);

        foreach ($definitions as $slug => $definition) {
            if (!is_string($slug) || !is_array($definition)) {
                throw new RuntimeException('Vote callback configuration is invalid.');
            }
            $provider = new CallbackProvider(
                $slug,
                (string) ($definition['site_host'] ?? ''),
                (string) ($definition['callback_host'] ?? ''),
                (string) ($definition['method'] ?? ''),
                (string) ($definition['account_source'] ?? ''),
                (string) ($definition['account_parameter'] ?? ''),
                (string) ($definition['link_mode'] ?? ''),
                (string) ($definition['link_parameter'] ?? ''),
            );
            if (
                preg_match('/^[a-z][a-z0-9_-]{1,31}$/', $slug) !== 1
                || filter_var($provider->siteHost, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
                || filter_var($provider->callbackHost, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
                || !in_array($provider->method, ['GET', 'POST'], true)
                || !in_array($provider->accountSource, ['query', 'body'], true)
                || preg_match('/^[a-z][a-z0-9_]{0,31}$/', $provider->accountParameter) !== 1
                || !in_array($provider->linkMode, ['query', 'path_segment', 'path_suffix'], true)
                || ($provider->linkMode === 'query'
                    && preg_match('/^[a-z][a-z0-9_]{0,31}$/', $provider->linkParameter) !== 1)
                || ($provider->linkMode !== 'query' && $provider->linkParameter !== '')
            ) {
                throw new RuntimeException('Vote callback configuration is invalid.');
            }
            $this->providers[$slug] = $provider;
        }
    }

    public function bySlug(string $slug): ?CallbackProvider
    {
        return $this->providers[$slug] ?? null;
    }

    public function token(CallbackProvider $provider): string
    {
        if (strlen($this->secretKey) < 32) {
            return '';
        }

        return hash_hmac(
            'sha256',
            'fusiongen-vote-callback:v1:' . $provider->slug,
            $this->secretKey,
        );
    }

    public function tokenMatches(CallbackProvider $provider, string $candidate): bool
    {
        $expected = $this->token($provider);

        return $expected !== ''
            && preg_match('/^[a-f0-9]{64}$/D', $candidate) === 1
            && hash_equals($expected, $candidate);
    }

    public function forUrl(string $url): ?CallbackProvider
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host) ?? '';
        foreach ($this->providers as $provider) {
            if ($host === $provider->siteHost || str_ends_with($host, '.' . $provider->siteHost)) {
                return $provider;
            }
        }

        return null;
    }

    public function sourceAllowed(CallbackProvider $provider, string $ip): bool
    {
        $ip = self::publicIp($ip);
        if ($ip === null) {
            return false;
        }
        $key = 'vote_callback_dns_' . hash('sha256', $provider->callbackHost);
        $addresses = $this->cache->get($key);
        if (!is_array($addresses)) {
            $addresses = ($this->resolver)($provider->callbackHost);
            $addresses = self::publicAddresses($addresses);
            $this->cache->save($key, $addresses, 300);
        } else {
            $addresses = self::publicAddresses($addresses);
        }

        return in_array($ip, $addresses, true);
    }

    /** @return list<string> */
    private static function resolveHost(string $host): array
    {
        $addresses = [];
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                foreach (['ip', 'ipv6'] as $key) {
                    if (is_string($record[$key] ?? null)) {
                        $addresses[] = $record[$key];
                    }
                }
            }
        }
        if ($addresses === []) {
            $addresses = gethostbynamel($host) ?: [];
        }

        return self::publicAddresses($addresses);
    }

    /** @param array<mixed> $addresses
     *  @return list<string>
     */
    private static function publicAddresses(array $addresses): array
    {
        $public = [];
        foreach ($addresses as $address) {
            if (!is_string($address)) {
                continue;
            }
            $normalized = self::publicIp($address);
            if ($normalized !== null) {
                $public[] = $normalized;
            }
        }

        return array_values(array_unique($public));
    }

    private static function publicIp(string $ip): ?string
    {
        if (filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
        ) === false) {
            return null;
        }
        $packed = @inet_pton($ip);
        if ($packed === false) {
            return null;
        }
        $normalized = @inet_ntop($packed);

        return is_string($normalized) ? $normalized : null;
    }
}
