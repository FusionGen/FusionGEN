<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/** Enforces the one-vote-per-user invariant that the legacy schema could not guarantee. */
final class HardenPollVotes extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('sideboxes_poll_votes')) {
            return;
        }

        $votes = $this->db->protectIdentifiers('sideboxes_poll_votes');
        $answers = $this->db->protectIdentifiers('sideboxes_poll_answers');
        if (!$this->db->fieldExists('vote_id', 'sideboxes_poll_votes')) {
            if ($this->db->query(
                'ALTER TABLE ' . $votes
                . ' ADD COLUMN vote_id BIGINT UNSIGNED NOT NULL '
                . 'AUTO_INCREMENT PRIMARY KEY FIRST',
            ) === false) {
                throw new RuntimeException('Poll vote primary key could not be created.');
            }
        }

        if ($this->db->query(
            'DELETE votes FROM ' . $votes . ' votes '
            . 'LEFT JOIN ' . $answers . ' answers '
            . 'ON answers.answerid = votes.answerid '
            . 'AND answers.questionid = votes.questionid '
            . 'WHERE votes.questionid IS NULL '
            . 'OR votes.answerid IS NULL '
            . 'OR votes.userid IS NULL '
            . 'OR answers.answerid IS NULL',
        ) === false) {
            throw new RuntimeException('Invalid poll votes could not be removed.');
        }
        if ($this->db->query(
            'DELETE votes FROM ' . $votes . ' votes INNER JOIN ('
            . 'SELECT questionid, userid, MIN(vote_id) AS retained_id '
            . 'FROM ' . $votes . ' GROUP BY questionid, userid '
            . 'HAVING COUNT(*) > 1) duplicates '
            . 'ON duplicates.questionid = votes.questionid '
            . 'AND duplicates.userid = votes.userid '
            . 'WHERE votes.vote_id <> duplicates.retained_id',
        ) === false) {
            throw new RuntimeException('Duplicate poll votes could not be removed.');
        }
        $changed = false;
        if (!$this->hasIndex('sideboxes_poll_votes', 'fg_poll_question_user')) {
            $this->forge->addUniqueKey(['questionid', 'userid'], 'fg_poll_question_user');
            $changed = true;
        }
        if (!$this->hasIndex('sideboxes_poll_votes', 'fg_poll_answer')) {
            $this->forge->addKey(['questionid', 'answerid'], false, false, 'fg_poll_answer');
            $changed = true;
        }
        if ($changed) {
            if (!$this->forge->processIndexes('sideboxes_poll_votes')) {
                throw new RuntimeException('Poll vote indexes could not be created.');
            }
        }
    }

    public function down(): void
    {
        if (!$this->db->tableExists('sideboxes_poll_votes')) {
            return;
        }

        if ($this->hasIndex('sideboxes_poll_votes', 'fg_poll_question_user')) {
            $this->forge->dropKey('sideboxes_poll_votes', 'fg_poll_question_user');
        }
        if (
            $this->hasIndex('sideboxes_poll_votes', 'fg_poll_answer')
            && !$this->hasForeignKey('sideboxes_poll_votes', 'fg_poll_vote_answer')
        ) {
            $this->forge->dropKey('sideboxes_poll_votes', 'fg_poll_answer');
        }
    }

    private function hasIndex(string $table, string $name): bool
    {
        foreach ($this->db->getIndexData($table) as $key => $index) {
            $indexName = is_object($index) && isset($index->name)
                ? (string) $index->name
                : (string) $key;
            if (strcasecmp($indexName, $name) === 0) {
                return true;
            }
        }

        return false;
    }

    private function hasForeignKey(string $table, string $name): bool
    {
        foreach ($this->db->getForeignKeyData($table) as $foreignKey) {
            $constraint = is_object($foreignKey)
                ? ($foreignKey->constraint_name ?? $foreignKey->constraintName ?? null)
                : null;
            if (is_string($constraint) && strcasecmp($constraint, $name) === 0) {
                return true;
            }
        }

        return false;
    }
}
