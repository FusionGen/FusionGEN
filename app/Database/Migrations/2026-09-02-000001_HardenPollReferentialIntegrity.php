<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/** Completes poll constraints for existing installations and future updates. */
final class HardenPollReferentialIntegrity extends Migration
{
    public function up(): void
    {
        if (
            !$this->db->tableExists('sideboxes_poll_questions')
            || !$this->db->tableExists('sideboxes_poll_answers')
            || !$this->db->tableExists('sideboxes_poll_votes')
        ) {
            return;
        }

        $votes = $this->db->protectIdentifiers('sideboxes_poll_votes');
        $answers = $this->db->protectIdentifiers('sideboxes_poll_answers');
        if ($this->db->query(
            'DELETE votes FROM ' . $votes . ' votes '
            . 'LEFT JOIN ' . $answers . ' answers '
            . 'ON answers.questionid = votes.questionid '
            . 'AND answers.answerid = votes.answerid '
            . 'WHERE votes.questionid IS NULL '
            . 'OR votes.answerid IS NULL '
            . 'OR votes.userid IS NULL '
            . 'OR votes.userid <= 0 '
            . 'OR answers.answerid IS NULL',
        ) === false) {
            throw new RuntimeException('Invalid poll votes could not be removed.');
        }
        if ($this->db->query(
            'DELETE votes FROM ' . $votes . ' votes '
            . 'INNER JOIN ('
            . 'SELECT questionid, userid, MIN(vote_id) AS retained_id '
            . 'FROM ' . $votes . ' '
            . 'GROUP BY questionid, userid HAVING COUNT(*) > 1'
            . ') duplicates '
            . 'ON duplicates.questionid = votes.questionid '
            . 'AND duplicates.userid = votes.userid '
            . 'WHERE votes.vote_id <> duplicates.retained_id',
        ) === false) {
            throw new RuntimeException('Duplicate poll votes could not be removed.');
        }
        if ($this->db->query(
            'UPDATE ' . $votes . ' SET time = 0 WHERE time IS NULL',
        ) === false) {
            throw new RuntimeException('Poll vote timestamps could not be normalized.');
        }

        if (!$this->forge->modifyColumn('sideboxes_poll_votes', [
            'questionid' => ['type' => 'INT', 'null' => false],
            'answerid' => ['type' => 'INT', 'null' => false],
            'userid' => ['type' => 'INT', 'null' => false],
            'time' => ['type' => 'INT', 'null' => false],
        ])) {
            throw new RuntimeException('Poll vote columns could not be hardened.');
        }

        if (!$this->hasIndex('sideboxes_poll_answers', 'fg_poll_question_answer')) {
            $this->forge->addUniqueKey(
                ['questionid', 'answerid'],
                'fg_poll_question_answer',
            );
            if (!$this->forge->processIndexes('sideboxes_poll_answers')) {
                throw new RuntimeException('Poll answer index could not be created.');
            }
        }
        if (!$this->hasIndex('sideboxes_poll_votes', 'fg_poll_question_user')) {
            $this->forge->addUniqueKey(
                ['questionid', 'userid'],
                'fg_poll_question_user',
            );
            if (!$this->forge->processIndexes('sideboxes_poll_votes')) {
                throw new RuntimeException('Poll vote uniqueness could not be enforced.');
            }
        }
        if (!$this->hasIndex('sideboxes_poll_votes', 'fg_poll_answer')) {
            $this->forge->addKey(
                ['questionid', 'answerid'],
                false,
                false,
                'fg_poll_answer',
            );
            if (!$this->forge->processIndexes('sideboxes_poll_votes')) {
                throw new RuntimeException('Poll answer lookup index could not be created.');
            }
        }
        if (!$this->hasForeignKey('sideboxes_poll_votes', 'fg_poll_vote_answer')) {
            if ($this->db->query(
                'ALTER TABLE '
                . $this->db->protectIdentifiers('sideboxes_poll_votes')
                . ' ADD CONSTRAINT `fg_poll_vote_answer` '
                . 'FOREIGN KEY (`questionid`, `answerid`) REFERENCES '
                . $this->db->protectIdentifiers('sideboxes_poll_answers')
                . ' (`questionid`, `answerid`) '
                . 'ON DELETE CASCADE ON UPDATE RESTRICT',
            ) === false) {
                throw new RuntimeException('Poll vote foreign key could not be created.');
            }
        }
    }

    public function down(): void
    {
        if (
            !$this->db->tableExists('sideboxes_poll_answers')
            || !$this->db->tableExists('sideboxes_poll_votes')
        ) {
            return;
        }

        if ($this->hasForeignKey('sideboxes_poll_votes', 'fg_poll_vote_answer')) {
            $this->db->query(
                'ALTER TABLE '
                . $this->db->protectIdentifiers('sideboxes_poll_votes')
                . ' DROP FOREIGN KEY `fg_poll_vote_answer`',
            );
        }
        if ($this->hasIndex('sideboxes_poll_answers', 'fg_poll_question_answer')) {
            $this->forge->dropKey(
                'sideboxes_poll_answers',
                'fg_poll_question_answer',
            );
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
