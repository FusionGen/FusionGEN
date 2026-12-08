<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/** Adds the covering prefix needed by current-week voter leaderboards. */
final class AddTopVoterIndex extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('vote_log') || $this->hasIndex('vote_log_time_user')) {
            return;
        }

        $this->forge->addKey(['time', 'user_id'], false, false, 'vote_log_time_user');
        if (!$this->forge->processIndexes('vote_log')) {
            throw new RuntimeException('Top voter index could not be created.');
        }
    }

    public function down(): void
    {
        // Vote history and its performance index are retained on rollback.
    }

    private function hasIndex(string $name): bool
    {
        foreach ($this->db->getIndexData('vote_log') as $key => $index) {
            $indexName = is_object($index) && isset($index->name)
                ? (string) $index->name
                : (string) $key;
            if (strcasecmp($indexName, $name) === 0) {
                return true;
            }
        }

        return false;
    }
}
