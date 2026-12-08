<?php

declare(strict_types=1);

namespace Modules\Ucp\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use Throwable;

/** Atomically limits security-alert emails per account and event. */
final class SecurityNotificationThrottle
{
    private const TABLE = 'fg_security_notification_throttles';

    public function __construct(private readonly BaseConnection $database)
    {
    }

    public function claim(
        int $realmId,
        int $accountId,
        SecurityNotificationEvent $event,
        int $cooldownSeconds,
    ): bool {
        if ($realmId <= 0 || $accountId <= 0 || $cooldownSeconds < 1) {
            return false;
        }

        $now = time();
        try {
            $this->database->transBegin();
            $table = $this->database->protectIdentifiers(self::TABLE, true);
            $row = $this->database->query(
                'SELECT * FROM ' . $table
                    . ' WHERE realm_id = ? AND account_id = ? AND event = ? FOR UPDATE',
                [$realmId, $accountId, $event->value],
            )->getRowArray();
            if (
                is_array($row)
                && (int) ($row['last_notified_at'] ?? 0) > $now - $cooldownSeconds
            ) {
                $this->database->transCommit();

                return false;
            }

            $data = [
                'realm_id' => $realmId,
                'account_id' => $accountId,
                'event' => $event->value,
                'last_notified_at' => $now,
            ];
            $written = is_array($row)
                ? $this->database->table(self::TABLE)->where([
                    'realm_id' => $realmId,
                    'account_id' => $accountId,
                    'event' => $event->value,
                ])->update(['last_notified_at' => $now])
                : $this->database->table(self::TABLE)->insert($data);
            if ($written !== true || $this->database->transStatus() === false) {
                $this->database->transRollback();

                return false;
            }
            $this->database->transCommit();

            return true;
        } catch (Throwable $exception) {
            $this->database->transRollback();
            log_message('warning', 'Security notification throttle failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
