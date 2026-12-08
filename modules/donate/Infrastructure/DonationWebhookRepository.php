<?php

namespace Modules\Donate\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

/** Durable, leased webhook inbox with payload-conflict detection. */
final class DonationWebhookRepository
{
    public function __construct(private readonly BaseConnection $database)
    {
    }

    public function claimVerified(
        string $gateway,
        string $eventId,
        string $eventType,
        string $resourceId,
        string $rawPayload,
    ): ?string {
        $this->assertIdentity($gateway, $eventId, $eventType, $resourceId, $rawPayload);
        $hash = hash('sha256', $rawPayload);
        $token = bin2hex(random_bytes(32));
        $now = gmdate('Y-m-d H:i:s');
        $lease = gmdate('Y-m-d H:i:s', time() + 60);
        try {
            $inserted = $this->database->table('donation_webhook_events')->insert([
                'gateway' => $gateway,
                'event_id' => $eventId,
                'event_type' => $eventType,
                'resource_id' => $resourceId,
                'payload_hash' => $hash,
                'payload' => $rawPayload,
                'status' => 'processing',
                'attempts' => 1,
                'processing_token' => $token,
                'lease_expires_at' => $lease,
                'last_error' => null,
                'created_at' => $now,
                'updated_at' => $now,
                'processed_at' => null,
            ]);
            if ($inserted) {
                return $token;
            }
        } catch (Throwable) {
            // A concurrent delivery can win the unique gateway/event key.
        }

        $row = $this->database->table('donation_webhook_events')
            ->where('gateway', $gateway)
            ->where('event_id', $eventId)
            ->limit(1)
            ->get()
            ->getRowArray();
        if (!is_array($row)) {
            throw new RuntimeException('The verified webhook could not be persisted.');
        }
        if (
            !hash_equals((string) $row['payload_hash'], $hash)
            || !hash_equals((string) $row['event_type'], $eventType)
            || !hash_equals((string) $row['resource_id'], $resourceId)
        ) {
            throw new RuntimeException('A webhook event ID was reused with different data.');
        }
        if ((string) $row['status'] === 'processed') {
            return null;
        }
        $leaseExpires = strtotime((string) ($row['lease_expires_at'] ?? '')) ?: 0;
        if ((string) $row['status'] === 'processing' && $leaseExpires > time()) {
            return null;
        }
        $updated = $this->database->table('donation_webhook_events')
            ->where('id', (int) $row['id'])
            ->where('status', (string) $row['status'])
            ->where('processing_token', $row['processing_token'])
            ->update([
                'status' => 'processing',
                'attempts' => (int) $row['attempts'] + 1,
                'processing_token' => $token,
                'lease_expires_at' => $lease,
                'last_error' => null,
                'updated_at' => $now,
            ]);
        if (!$updated || $this->database->affectedRows() !== 1) {
            return null;
        }

        return $token;
    }

    public function markProcessed(string $gateway, string $eventId, string $token): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $updated = $this->database->table('donation_webhook_events')
            ->where('gateway', $gateway)
            ->where('event_id', $eventId)
            ->where('status', 'processing')
            ->where('processing_token', $token)
            ->update([
                'status' => 'processed',
                'processing_token' => null,
                'lease_expires_at' => null,
                'last_error' => null,
                'updated_at' => $now,
                'processed_at' => $now,
            ]);
        if (!$updated || $this->database->affectedRows() !== 1) {
            throw new RuntimeException('Webhook processing state changed unexpectedly.');
        }
    }

    public function markFailed(string $gateway, string $eventId, string $token, string $message): void
    {
        $this->database->table('donation_webhook_events')
            ->where('gateway', $gateway)
            ->where('event_id', $eventId)
            ->where('status', 'processing')
            ->where('processing_token', $token)
            ->update([
                'status' => 'failed',
                'processing_token' => null,
                'lease_expires_at' => null,
                'last_error' => mb_substr($message, 0, 1000),
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
    }

    private function assertIdentity(
        string $gateway,
        string $eventId,
        string $eventType,
        string $resourceId,
        string $rawPayload,
    ): void {
        if (
            preg_match('/^[a-z][a-z0-9_-]{0,31}$/D', $gateway) !== 1
            || preg_match('/^[A-Za-z0-9._-]{1,128}$/D', $eventId) !== 1
            || preg_match('/^[A-Za-z0-9._-]{1,100}$/D', $eventType) !== 1
            || preg_match('/^[A-Za-z0-9._-]{1,191}$/D', $resourceId) !== 1
            || $rawPayload === ''
            || strlen($rawPayload) > 262_144
        ) {
            throw new RuntimeException('Verified webhook identity is invalid.');
        }
    }
}
