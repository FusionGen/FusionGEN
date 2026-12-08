<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use Config\Encryption;
use DateTimeImmutable;
use RuntimeException;

/** Replaces raw-IP visitor logs with keyed, pseudonymous daily records. */
final class CreateDailyVisitorStatistics extends Migration
{
    public function __construct(?\CodeIgniter\Database\Forge $forge = null, private readonly ?string $upgradeSecret = null)
    {
        parent::__construct($forge);
    }

    private const TABLE = 'fg_daily_visitors';

    public function up(): void
    {
        if (!$this->db->tableExists(self::TABLE)) {
            $this->forge->addField([
                'visit_date' => ['type' => 'DATE'],
                'visitor_key' => ['type' => 'CHAR', 'constraint' => 64],
                'first_seen' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            ]);
            $this->forge->addKey(['visit_date', 'visitor_key'], true);
            $this->forge->addKey('visitor_key');
            $this->forge->createTable(self::TABLE, true, [
                'ENGINE' => 'InnoDB',
                'DEFAULT CHARACTER SET' => 'ascii',
                'COLLATE' => 'ascii_bin',
            ]);
        }

        if ($this->db->tableExists('visitor_log')) {
            $this->importLegacyRows();
            $this->forge->dropTable('visitor_log', true);
        }
    }

    public function down(): void
    {
        // Privacy-preserving statistics remain intact during a rollback.
    }

    private function importLegacyRows(): void
    {
        $secret = $this->upgradeSecret ?? config(Encryption::class)->key;
        if (strlen($secret) < 32) {
            throw new RuntimeException('A valid encryption key is required to anonymize visitor history.');
        }

        $lastId = 0;
        do {
            $rows = $this->db->table('visitor_log')
                ->select('id, date, ip, timestamp')
                ->where('id >', $lastId)
                ->orderBy('id', 'ASC')
                ->limit(500)
                ->get()
                ->getResultArray();
            $values = [];
            foreach ($rows as $row) {
                $lastId = max($lastId, (int) ($row['id'] ?? 0));
                $date = (string) ($row['date'] ?? '');
                $address = inet_pton((string) ($row['ip'] ?? ''));
                $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                if (!is_string($address) || $parsed === false || $parsed->format('Y-m-d') !== $date) {
                    continue;
                }
                $timestamp = max(1, min(4294967295, (int) ($row['timestamp'] ?? 0)));
                $values[] = [
                    'visit_date' => $date,
                    'visitor_key' => hash_hmac('sha256', $address, $secret),
                    'first_seen' => $timestamp,
                ];
            }
            if ($values !== []) {
                $inserted = $this->db->table(self::TABLE)->ignore(true)->insertBatch($values);
                if ($inserted === false) {
                    throw new RuntimeException('Historical visitor statistics could not be anonymized.');
                }
            }
        } while (count($rows) === 500);
    }
}
