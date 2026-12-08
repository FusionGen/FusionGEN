<?php

declare(strict_types=1);

namespace FusionGen\Audit;

use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use JsonException;
use RuntimeException;

/** Writes bounded, redacted security and operational events to the CMS audit log. */
final class CmsAuditLogger
{
    public const STATUS_FAILED = 'failed';
    public const STATUS_SUCCEED = 'succeed';

    private const MAX_CONTEXT_BYTES = 32768;
    private const SENSITIVE_KEY_PATTERN = '/(?:authorization|cookie|credential|password|secret|token)/i';

    public function __construct(private readonly BaseConnection $database)
    {
    }

    /** @param array<string, mixed> $context */
    public function record(
        string $module,
        string $type,
        string $event,
        string $message,
        array $context = [],
        string $status = self::STATUS_SUCCEED,
        int $userId = 0,
        string $ip = '0.0.0.0',
    ): void {
        if (!in_array($status, [self::STATUS_FAILED, self::STATUS_SUCCEED], true)) {
            throw new InvalidArgumentException('The CMS audit status is invalid.');
        }

        $encodedContext = $this->encodeContext($context);
        $inserted = $this->database->table('logs')->insert([
            'module' => $this->bounded($module, 80, 'system'),
            'user_id' => max(0, $userId),
            'type' => $this->bounded($type, 120, 'event'),
            'event' => $this->bounded($event, 255, 'unknown'),
            'message' => $this->bounded($message, 8192, 'CMS event'),
            'status' => $status,
            'custom' => $encodedContext,
            'ip' => $this->ip($ip),
            'time' => time(),
        ]);

        if ($inserted !== true) {
            throw new RuntimeException('The CMS audit event could not be stored.');
        }
    }

    /** @param array<string, mixed> $context
     *  @throws JsonException
     */
    private function encodeContext(array $context): string
    {
        $encoded = json_encode(
            $this->redact($context),
            JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES,
        );
        if (strlen($encoded) > self::MAX_CONTEXT_BYTES) {
            throw new InvalidArgumentException('The CMS audit context is too large.');
        }

        return $encoded;
    }

    /** @param array<string, mixed> $values
     *  @return array<string, mixed>
     */
    private function redact(array $values): array
    {
        foreach ($values as $key => &$value) {
            if (preg_match(self::SENSITIVE_KEY_PATTERN, (string) $key) === 1) {
                $value = '[redacted]';
            } elseif (is_array($value)) {
                $value = $this->redact($value);
            } elseif (is_object($value) || is_resource($value)) {
                $value = '[unsupported]';
            }
        }

        return $values;
    }

    private function bounded(string $value, int $length, string $fallback): string
    {
        $value = trim($value);

        return mb_substr($value !== '' ? $value : $fallback, 0, $length);
    }

    private function ip(string $ip): string
    {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : '0.0.0.0';
    }
}
