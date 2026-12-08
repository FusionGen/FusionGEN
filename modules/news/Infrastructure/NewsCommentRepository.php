<?php

namespace Modules\News\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use Modules\News\Domain\NewsComment;
use RuntimeException;

/** Native CI4 persistence for the existing CMS comments and articles tables. */
final class NewsCommentRepository
{
    public function __construct(
        private readonly BaseConnection $db,
        private readonly NewsCache $cache,
    ) {
    }

    /** @return list<NewsComment> */
    public function forArticle(int $articleId): array
    {
        $rows = $this->db->table('comments')
            ->select('id, article_id, author_id, timestamp, content, is_gm')
            ->where('article_id', $articleId)
            ->where('content !=', '')
            ->orderBy('id', 'DESC')
            ->limit(200)
            ->get()
            ->getResultArray();

        $names = $this->authorNames(array_column($rows, 'author_id'));

        return array_map(function (array $row) use ($names): NewsComment {
            $authorId = (int) $row['author_id'];

            return new NewsComment(
                (int) $row['id'],
                (int) $row['article_id'],
                $authorId,
                $names[$authorId] ?? (string) lang('News.accountNumber', [$authorId]),
                (int) $row['timestamp'],
                (string) $row['content'],
                (bool) $row['is_gm'],
            );
        }, $rows);
    }

    public function commentsEnabled(int $articleId): bool
    {
        return $this->db->table('articles')
            ->select('id')
            ->where('id', $articleId)
            ->where('comments !=', -1)
            ->limit(1)
            ->get()
            ->getRowArray() !== null;
    }

    public function create(int $articleId, int $authorId, string $author, string $content, bool $isStaff): ?NewsComment
    {
        $timestamp = time();
        $this->db->transStart();

        $this->db->table('articles')
            ->set('comments', 'comments + 1', false)
            ->where('id', $articleId)
            ->where('comments !=', -1)
            ->update();

        if ($this->db->affectedRows() !== 1) {
            $this->db->transComplete();

            return null;
        }

        $this->db->table('comments')->insert([
            'article_id' => $articleId,
            'author_id' => $authorId,
            'timestamp' => $timestamp,
            'content' => $content,
            'is_gm' => $isStaff ? 1 : 0,
        ]);
        $commentId = (int) $this->db->insertID();
        $this->db->transComplete();

        if (!$this->db->transStatus() || $commentId <= 0) {
            throw new RuntimeException((string) lang('News.commentSaveFailed'));
        }

        $this->cache->invalidateArticle($articleId);
        $this->cache->invalidateCollection();

        return new NewsComment($commentId, $articleId, $authorId, $author, $timestamp, $content, $isStaff);
    }

    public function delete(int $commentId): bool
    {
        $this->db->transStart();
        $row = $this->db->query(
            'SELECT article_id FROM ' . $this->db->prefixTable('comments') . ' WHERE id = ? LIMIT 1 FOR UPDATE',
            [$commentId],
        )->getRowArray();

        if ($row === null) {
            $this->db->transComplete();

            return false;
        }

        $articleId = (int) $row['article_id'];
        $this->db->table('comments')->where('id', $commentId)->delete();
        if ($this->db->affectedRows() !== 1) {
            $this->db->transComplete();

            return false;
        }
        $this->db->table('articles')
            ->set('comments', 'comments - 1', false)
            ->where('id', $articleId)
            ->where('comments >', 0)
            ->update();
        $this->db->transComplete();

        if (!$this->db->transStatus()) {
            throw new RuntimeException((string) lang('News.commentDeleteFailed'));
        }

        $this->cache->invalidateArticle($articleId);
        $this->cache->invalidateCollection();

        return true;
    }

    /** @param list<mixed> $ids
     *  @return array<int, string>
     */
    private function authorNames(array $ids): array
    {
        $accountIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        if ($accountIds === []) {
            return [];
        }

        $rows = $this->db->table('account_data')
            ->select('id, nickname')
            ->whereIn('id', $accountIds)
            ->get()
            ->getResultArray();
        $names = [];
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            $nickname = $row['nickname'] ?? null;
            if ($id > 0 && is_string($nickname) && $nickname !== '') {
                $names[$id] = $nickname;
            }
        }

        return $names;
    }
}
