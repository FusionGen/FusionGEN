<?php

declare(strict_types=1);

namespace FusionGen\Captcha;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Session\SessionInterface;
use Config\Site;

/**
 * Session-bound, one-time proof-of-work CAPTCHA without third-party services.
 *
 * The browser only receives random challenge material. Challenge state and
 * redeemed tokens remain server-side and support several concurrent forms.
 */
final class FusionCaptchaChallenge
{
    private const SESSION_KEY = 'fusiongen.fusion_captcha';
    private const MAX_ACTIVE_CHALLENGES = 8;
    private const MAX_ACTIVE_TOKENS = 8;
    private const MAX_NONCE = 4_294_967_295;

    public function __construct(
        private readonly SessionInterface $session,
        private readonly CacheInterface $cache,
        private readonly Site $site,
        private readonly string $secret,
    ) {
    }

    /**
     * @return array{id: string, salt: string, difficulty: int, expiresIn: int}|null
     */
    public function issue(string $action, string $ipAddress, string $userAgent): ?array
    {
        if (!$this->validRequestContext($action, $ipAddress)) {
            return null;
        }

        $now = time();
        $state = $this->state($now);
        if (!$this->allow(
            $state,
            'challenge',
            $ipAddress,
            $this->site->fusionCaptchaChallengesPerMinute,
            $now,
        )) {
            $this->persist($state);
            throw new FusionCaptchaRateLimitException('FusionCaptcha challenge rate limit reached.');
        }

        $id = $this->randomToken();
        $salt = $this->randomToken(16);
        $expiresAt = $now + $this->site->fusionCaptchaChallengeTtl;
        $state['challenges'][$this->tokenHash($id)] = [
            'action' => $action,
            'salt' => $salt,
            'difficulty' => $this->site->fusionCaptchaDifficulty,
            'expiresAt' => $expiresAt,
            'binding' => $this->binding($ipAddress, $userAgent),
        ];
        $state['challenges'] = array_slice(
            $state['challenges'],
            -self::MAX_ACTIVE_CHALLENGES,
            null,
            true,
        );
        $this->persist($state);

        return [
            'id' => $id,
            'salt' => $salt,
            'difficulty' => $this->site->fusionCaptchaDifficulty,
            'expiresIn' => $this->site->fusionCaptchaChallengeTtl,
        ];
    }

    public function redeem(
        string $id,
        string $nonce,
        string $action,
        string $ipAddress,
        string $userAgent,
    ): ?string {
        if (!$this->validRequestContext($action, $ipAddress)) {
            return null;
        }

        $now = time();
        $state = $this->state($now);
        if (!$this->allow(
            $state,
            'redeem',
            $ipAddress,
            $this->site->fusionCaptchaRedeemsPerMinute,
            $now,
        )) {
            $this->persist($state);
            throw new FusionCaptchaRateLimitException('FusionCaptcha redemption rate limit reached.');
        }

        $challengeKey = $this->tokenHash($id);
        $challenge = $state['challenges'][$challengeKey] ?? null;
        unset($state['challenges'][$challengeKey]);
        if (
            !is_array($challenge)
            || !ctype_digit($nonce)
            || strlen($nonce) > 10
            || (int) $nonce > self::MAX_NONCE
            || ($challenge['expiresAt'] ?? 0) < $now
            || !is_string($challenge['action'] ?? null)
            || !hash_equals($challenge['action'], $action)
            || !is_string($challenge['binding'] ?? null)
            || !hash_equals($challenge['binding'], $this->binding($ipAddress, $userAgent))
            || !is_string($challenge['salt'] ?? null)
            || !is_int($challenge['difficulty'] ?? null)
            || !$this->solves(
                $id,
                $action,
                $challenge['salt'],
                $nonce,
                $challenge['difficulty'],
            )
        ) {
            $this->persist($state);

            return null;
        }

        $token = $this->randomToken();
        $state['tokens'][$this->tokenHash($token)] = [
            'action' => $action,
            'expiresAt' => $now + $this->site->fusionCaptchaTokenTtl,
            'binding' => $this->binding($ipAddress, $userAgent),
        ];
        $state['tokens'] = array_slice(
            $state['tokens'],
            -self::MAX_ACTIVE_TOKENS,
            null,
            true,
        );
        $this->persist($state);

        return $token;
    }

    public function verify(
        string $token,
        string $action,
        string $ipAddress,
        string $userAgent,
    ): bool {
        if (
            $token === ''
            || strlen($token) > 64
            || !$this->validRequestContext($action, $ipAddress)
        ) {
            return false;
        }

        $now = time();
        $state = $this->state($now);
        $tokenKey = $this->tokenHash($token);
        $record = $state['tokens'][$tokenKey] ?? null;

        // Consume before checking so every presented token is strictly one-time.
        unset($state['tokens'][$tokenKey]);
        $this->persist($state);

        return is_array($record)
            && ($record['expiresAt'] ?? 0) >= $now
            && is_string($record['action'] ?? null)
            && hash_equals($record['action'], $action)
            && is_string($record['binding'] ?? null)
            && hash_equals($record['binding'], $this->binding($ipAddress, $userAgent));
    }

    /**
     * @return array{
     *     challenges: array<string, array<string, mixed>>,
     *     tokens: array<string, array<string, mixed>>,
     *     rates: array<string, array{window: int, count: int}>
     * }
     */
    private function state(int $now): array
    {
        $state = $this->session->get(self::SESSION_KEY);
        if (!is_array($state)) {
            $state = [];
        }

        $challenges = is_array($state['challenges'] ?? null) ? $state['challenges'] : [];
        $tokens = is_array($state['tokens'] ?? null) ? $state['tokens'] : [];
        $rates = is_array($state['rates'] ?? null) ? $state['rates'] : [];

        $challenges = array_filter(
            $challenges,
            static fn (mixed $record): bool => is_array($record)
                && is_int($record['expiresAt'] ?? null)
                && $record['expiresAt'] >= $now,
        );
        $tokens = array_filter(
            $tokens,
            static fn (mixed $record): bool => is_array($record)
                && is_int($record['expiresAt'] ?? null)
                && $record['expiresAt'] >= $now,
        );
        $rates = array_filter(
            $rates,
            static fn (mixed $record): bool => is_array($record)
                && is_int($record['window'] ?? null)
                && $record['window'] + 60 > $now,
        );

        return compact('challenges', 'tokens', 'rates');
    }

    /** @param array<string, mixed> $state */
    private function persist(array $state): void
    {
        $this->session->set(self::SESSION_KEY, $state);
    }

    /** @param array<string, mixed> $state */
    private function allow(
        array &$state,
        string $scope,
        string $ipAddress,
        int $limit,
        int $now,
    ): bool {
        $identity = $this->tokenHash($scope . '|' . $ipAddress);
        $rate = $state['rates'][$identity] ?? null;
        if (!is_array($rate) || ($rate['window'] ?? 0) + 60 <= $now) {
            $rate = ['window' => $now, 'count' => 0];
        }
        if (($rate['count'] ?? $limit) >= $limit) {
            return false;
        }

        ++$rate['count'];
        $state['rates'][$identity] = $rate;

        // Also cap requests by IP across discarded browser sessions.
        $cacheKey = 'fusion_captcha_rate_' . $identity;
        $cached = $this->cache->get($cacheKey);
        if (is_int($cached) && $cached >= $limit) {
            return false;
        }
        if (is_int($cached)) {
            $this->cache->increment($cacheKey);
        } else {
            $this->cache->save($cacheKey, 1, 60);
        }

        return true;
    }

    private function solves(
        string $id,
        string $action,
        string $salt,
        string $nonce,
        int $difficulty,
    ): bool {
        $hash = hash('sha256', $id . ':' . $action . ':' . $salt . ':' . $nonce, true);
        $wholeBytes = intdiv($difficulty, 8);
        $remainingBits = $difficulty % 8;
        if ($wholeBytes > 0 && substr($hash, 0, $wholeBytes) !== str_repeat("\0", $wholeBytes)) {
            return false;
        }
        if ($remainingBits === 0) {
            return true;
        }

        return (ord($hash[$wholeBytes]) >> (8 - $remainingBits)) === 0;
    }

    private function binding(string $ipAddress, string $userAgent): string
    {
        return hash_hmac(
            'sha256',
            $ipAddress . "\0" . substr($userAgent, 0, 512),
            $this->secret,
        );
    }

    private function tokenHash(string $value): string
    {
        return hash_hmac('sha256', $value, $this->secret);
    }

    private function randomToken(int $bytes = 32): string
    {
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    }

    private function validRequestContext(string $action, string $ipAddress): bool
    {
        return preg_match('/^[a-z][a-z0-9_]{1,31}$/D', $action) === 1
            && filter_var($ipAddress, FILTER_VALIDATE_IP) !== false;
    }
}
