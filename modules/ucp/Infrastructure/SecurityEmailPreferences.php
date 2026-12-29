<?php

declare(strict_types=1);

namespace Modules\Ucp\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/** Only exclusions are stored. New events and accounts inherit the ACP defaults. */
final class SecurityEmailPreferences
{
    public const TABLE = 'fg_security_email_preferences';

    public function __construct(
        private readonly BaseConnection $database,
        private readonly UcpConfiguration $configuration,
    ) {
    }

    /** @return list<SecurityNotificationEvent> */
    public function availableEvents(): array
    {
        return array_values(array_filter(
            SecurityNotificationEvent::cases(),
            $this->configuration->allowsSecurityEmail(...),
        ));
    }

    /** @return list<string> */
    public function disabled(int $realmId, int $accountId): array
    {
        $row = $this->database->table(self::TABLE)
            ->select('disabled_events')
            ->where(['realm_id' => $realmId, 'account_id' => $accountId])
            ->get()->getRowArray();
        if ($row === null) {
            return [];
        }

        $disabled = json_decode($row['disabled_events'], true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($disabled) || !array_is_list($disabled)) {
            throw new RuntimeException('Invalid security email preferences.');
        }

        return $disabled;
    }

    public function operatorAllows(SecurityNotificationEvent $event): bool
    {
        return $this->configuration->allowsSecurityEmail($event);
    }

    public function accountAllows(int $realmId, int $accountId, SecurityNotificationEvent $event): bool
    {
        return !in_array($event->value, $this->disabled($realmId, $accountId), true);
    }

    /** @param array<string, mixed> $submitted */
    public function save(int $realmId, int $accountId, array $submitted): void
    {
        $disabled = self::selection($this->availableEvents(), $submitted, $this->disabled($realmId, $accountId));
        if (!$this->database->table(self::TABLE)->upsert([
            'realm_id' => $realmId,
            'account_id' => $accountId,
            'disabled_events' => json_encode($disabled, JSON_THROW_ON_ERROR),
        ])) {
            throw new RuntimeException('Could not save security email preferences.');
        }
    }

    /**
     * @param list<SecurityNotificationEvent> $available
     * @param array<string, mixed> $submitted
     * @param list<string> $previous
     * @return list<string>
     */
    public static function selection(array $available, array $submitted, array $previous): array
    {
        $keys = array_column($available, 'value');
        if (!$keys || count($keys) !== count($submitted) || array_diff_key($submitted, array_flip($keys))) {
            throw new \InvalidArgumentException('Incomplete or outdated security email selection.');
        }

        // Retain personal opt-outs for events temporarily hidden by the operator.
        $disabled = array_diff($previous, $keys);
        foreach ($keys as $key) {
            if ($submitted[$key] === '0') {
                $disabled[] = $key;
            } elseif ($submitted[$key] !== '1') {
                throw new \InvalidArgumentException('Invalid security email selection.');
            }
        }

        return array_values($disabled);
    }
}
