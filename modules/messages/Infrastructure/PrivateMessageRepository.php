<?php

declare(strict_types=1);

namespace Modules\Messages\Infrastructure;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use Modules\Messages\Domain\Mailbox;
use Modules\Messages\Domain\MessageRateLimitException;
use RuntimeException;
use Throwable;

/** Owns all persistence and ownership checks for private messages. */
final class PrivateMessageRepository
{
    public function __construct(private readonly BaseConnection $database)
    {
    }

    /** @return list<array<string, mixed>> */
    public function page(
        int $accountId,
        Mailbox $mailbox,
        int $limit,
        int $offset,
    ): array {
        return $this->mailboxQuery($accountId, $mailbox)
            ->orderBy('pm.time', 'DESC')
            ->orderBy('pm.id', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();
    }

    /** @return array{inbox: int, sent: int} */
    public function counts(int $accountId): array
    {
        $row = $this->database->query(
            'SELECT '
                . 'SUM(CASE WHEN user_id = ? AND deleted_user = 0 THEN 1 ELSE 0 END) AS inbox, '
                . 'SUM(CASE WHEN sender_id = ? AND deleted_sender = 0 THEN 1 ELSE 0 END) AS sent '
                . 'FROM private_message WHERE user_id = ? OR sender_id = ?',
            [$accountId, $accountId, $accountId, $accountId],
        )->getRowArray();

        return [
            'inbox' => max(0, (int) ($row['inbox'] ?? 0)),
            'sent' => max(0, (int) ($row['sent'] ?? 0)),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function recipientSuggestions(
        int $accountId,
        string $prefix,
        int $limit,
    ): array {
        return $this->database->table('account_data')
            ->select('*')
            ->where('id !=', $accountId)
            ->where('nickname IS NOT NULL', null, false)
            ->where('nickname !=', '')
            ->like('nickname', $prefix, 'after')
            ->orderBy('nickname', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function recipient(int $accountId, string $nickname): ?array
    {
        $rows = $this->database->table('account_data')
            ->select('*')
            ->where('id !=', $accountId)
            ->where('nickname', $nickname)
            ->limit(2)
            ->get()
            ->getResultArray();

        return count($rows) === 1 ? $rows[0] : null;
    }

    public function send(
        int $senderId,
        int $recipientId,
        string $title,
        string $message,
        int $minimumIntervalSeconds,
    ): int {
        if (
            $senderId <= 0
            || $recipientId <= 0
            || $senderId === $recipientId
            || trim($title) === ''
            || mb_strlen($title) > 50
            || trim($message) === ''
            || mb_strlen($message) > 16_000
        ) {
            throw new RuntimeException('The private-message input is invalid.');
        }
        $now = time();
        if (!$this->database->transBegin()) {
            throw new RuntimeException('The private-message transaction could not start.');
        }
        try {
            $sender = $this->database->query(
                'SELECT id FROM account_data WHERE id = ? FOR UPDATE',
                [$senderId],
            )->getRowArray();
            if (!is_array($sender)) {
                throw new RuntimeException('The message sender does not exist.');
            }
            $recipientExists = $this->database->table('account_data')
                ->where('id', $recipientId)
                ->countAllResults() === 1;
            if (!$recipientExists || $recipientId === $senderId) {
                throw new RuntimeException('The message recipient is invalid.');
            }

            $latest = $this->database->table('private_message')
                ->selectMax('time', 'latest')
                ->where('sender_id', $senderId)
                ->get()
                ->getRowArray();
            if (
                $minimumIntervalSeconds > 0
                && (int) ($latest['latest'] ?? 0) > $now - $minimumIntervalSeconds
            ) {
                throw new MessageRateLimitException('Private-message rate limit exceeded.');
            }

            $saved = $this->database->table('private_message')->insert([
                'user_id' => $recipientId,
                'sender_id' => $senderId,
                'title' => $title,
                'message' => $message,
                'time' => $now,
                'read' => 0,
                'deleted_user' => 0,
                'deleted_sender' => 0,
            ]);
            if (!$saved) {
                throw new RuntimeException('The private message could not be stored.');
            }
            $id = (int) $this->database->insertID();
            if (!$this->database->transCommit()) {
                throw new RuntimeException('The private-message transaction could not be committed.');
            }

            return $id;
        } catch (Throwable $exception) {
            $this->database->transRollback();

            throw $exception;
        }
    }

    /**
     * @return array{
     *     anchor: array<string, mixed>,
     *     correspondent: array<string, mixed>,
     *     messages: list<array<string, mixed>>
     * }|null
     */
    public function conversation(
        int $accountId,
        int $messageId,
        int $limit,
    ): ?array {
        if ($accountId <= 0 || $messageId <= 0 || $limit <= 0) {
            return null;
        }
        $anchor = $this->ownedMessage($accountId, $messageId);
        if ($anchor === null) {
            return null;
        }

        $correspondentId = (int) $anchor['sender_id'] === $accountId
            ? (int) $anchor['user_id']
            : (int) $anchor['sender_id'];
        $correspondent = $this->database->table('account_data')
            ->select('*')
            ->where('id', $correspondentId)
            ->get()
            ->getRowArray();
        if (!is_array($correspondent)) {
            return null;
        }

        $messages = $this->database->table('private_message AS pm')
            ->select(
                'pm.*, sender.nickname AS senderNickname, '
                . 'recipient.nickname AS recipientNickname, '
                . 'senderAvatar.avatar AS senderAvatarName',
            )
            ->join('account_data AS sender', 'sender.id = pm.sender_id')
            ->join('account_data AS recipient', 'recipient.id = pm.user_id')
            ->join('avatars AS senderAvatar', 'senderAvatar.id = sender.avatar', 'left')
            ->groupStart()
                ->groupStart()
                    ->where('pm.sender_id', $accountId)
                    ->where('pm.user_id', $correspondentId)
                    ->where('pm.deleted_sender', 0)
                ->groupEnd()
                ->orGroupStart()
                    ->where('pm.sender_id', $correspondentId)
                    ->where('pm.user_id', $accountId)
                    ->where('pm.deleted_user', 0)
                ->groupEnd()
            ->groupEnd()
            ->orderBy('pm.time', 'DESC')
            ->orderBy('pm.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        $this->database->table('private_message')
            ->where('sender_id', $correspondentId)
            ->where('user_id', $accountId)
            ->where('read', 0)
            ->set(['read' => 1])
            ->update();

        return [
            'anchor' => $anchor,
            'correspondent' => $correspondent,
            'messages' => array_reverse($messages),
        ];
    }

    public function delete(int $accountId, int $messageId, Mailbox $mailbox): bool
    {
        if ($accountId <= 0 || $messageId <= 0) {
            return false;
        }

        $field = $mailbox === Mailbox::Inbox
            ? 'deleted_user'
            : 'deleted_sender';
        $owner = $mailbox === Mailbox::Inbox ? 'user_id' : 'sender_id';
        $this->database->transException(true)->transStart();
        $updated = $this->database->table('private_message')
            ->where('id', $messageId)
            ->where($owner, $accountId)
            ->where($field, 0)
            ->set([$field => 1])
            ->update();
        if ($updated !== true || $this->database->affectedRows() !== 1) {
            $this->database->transRollback();

            return false;
        }
        $this->database->table('private_message')
            ->where('id', $messageId)
            ->where('deleted_sender', 1)
            ->where('deleted_user', 1)
            ->delete();
        if (!$this->database->transComplete()) {
            return false;
        }

        return $this->database->transStatus();
    }

    public function clear(int $accountId, Mailbox $mailbox): void
    {
        if ($accountId <= 0) {
            return;
        }
        $field = $mailbox === Mailbox::Inbox
            ? 'deleted_user'
            : 'deleted_sender';
        $owner = $mailbox === Mailbox::Inbox ? 'user_id' : 'sender_id';

        $this->database->transException(true)->transStart();
        $this->database->table('private_message')
            ->where($owner, $accountId)
            ->set([$field => 1])
            ->update();
        $this->database->table('private_message')
            ->where('deleted_user', 1)
            ->where('deleted_sender', 1)
            ->delete();
        $this->database->transComplete();
    }

    private function mailboxQuery(int $accountId, Mailbox $mailbox): BaseBuilder
    {
        $builder = $this->database->table('private_message AS pm');
        if ($mailbox === Mailbox::Inbox) {
            return $builder
                ->select('pm.*, correspondent.nickname AS correspondentNickname')
                ->join('account_data AS correspondent', 'correspondent.id = pm.sender_id')
                ->where('pm.user_id', $accountId)
                ->where('pm.deleted_user', 0);
        }

        return $builder
            ->select('pm.*, correspondent.nickname AS correspondentNickname')
            ->join('account_data AS correspondent', 'correspondent.id = pm.user_id')
            ->where('pm.sender_id', $accountId)
            ->where('pm.deleted_sender', 0);
    }

    /** @return array<string, mixed>|null */
    private function ownedMessage(int $accountId, int $messageId): ?array
    {
        $message = $this->database->table('private_message')
            ->select('*')
            ->where('id', $messageId)
            ->groupStart()
                ->groupStart()
                    ->where('sender_id', $accountId)
                    ->where('deleted_sender', 0)
                ->groupEnd()
                ->orGroupStart()
                    ->where('user_id', $accountId)
                    ->where('deleted_user', 0)
                ->groupEnd()
            ->groupEnd()
            ->get()
            ->getRowArray();

        return is_array($message) ? $message : null;
    }
}
