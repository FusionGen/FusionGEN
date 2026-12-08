<?php

namespace Modules\News\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Localization\JsonTranslations;
use Modules\News\Domain\NewsArticle;
use RuntimeException;

/** Cached native CI4 persistence for the existing FusionGEN articles table. */
final class NewsArticleRepository
{
    public function __construct(
        private readonly BaseConnection $db,
        private readonly NewsCache $cache,
    ) {
    }

    /** @return list<NewsArticle> */
    public function latest(string $locale, int $limit, int $offset): array
    {
        $limit = max(1, min($limit, 50));
        $offset = max(0, min($offset, 1_000_000));
        $loader = function () use ($limit, $offset): array {
            $rows = $this->db->table('articles')
                ->orderBy('id', 'DESC')
                ->limit($limit, $offset)
                ->get()
                ->getResultArray();

            return [
                'rows' => $rows,
                'authors' => $this->authors($rows),
            ];
        };
        $cached = $this->cache->collection($limit, $offset, $loader);
        if (
            !is_array($cached)
            || !is_array($cached['rows'] ?? null)
            || !is_array($cached['authors'] ?? null)
        ) {
            $cached = $loader();
        }

        $rows = array_values(array_filter(
            $cached['rows'],
            'is_array',
        ));
        $authors = $this->normalizeAuthors($cached['authors']);

        return array_map(
            fn (array $row): NewsArticle => $this->articleFromRow($row, $locale, $authors),
            $rows,
        );
    }

    public function count(): int
    {
        $loader = fn (): int => $this->db->table('articles')->countAllResults();
        $count = $this->cache->count($loader);

        return max(0, is_int($count) ? $count : $loader());
    }

    public function find(int $id, string $locale): ?NewsArticle
    {
        if ($id <= 0) {
            return null;
        }

        $loader = function () use ($id): array {
            $row = $this->db->table('articles')
                ->where('id', $id)
                ->limit(1)
                ->get()
                ->getRowArray();

            return $row === null
                ? ['found' => false]
                : [
                    'found' => true,
                    'row' => $row,
                    'authors' => $this->authors([$row]),
                ];
        };
        $cached = $this->cache->article($id, $loader);
        if (
            !is_array($cached)
            || !is_bool($cached['found'] ?? null)
        ) {
            $cached = $loader();
        }
        if (
            ($cached['found'] ?? false) !== true
            || !is_array($cached['row'] ?? null)
        ) {
            return null;
        }

        return $this->articleFromRow(
            $cached['row'],
            $locale,
            $this->normalizeAuthors($cached['authors'] ?? []),
        );
    }

    /** @return list<array<string, mixed>> */
    public function allForAdministration(): array
    {
        return $this->db->table('articles')
            ->orderBy('id', 'DESC')
            ->limit(500)
            ->get()
            ->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function findForAdministration(int $id): ?array
    {
        return $this->db->table('articles')->where('id', $id)->limit(1)->get()->getRowArray();
    }

    /** @param array<string, mixed> $article */
    public function createForAdministration(int $authorId, array $article): int
    {
        $inserted = $this->db->table('articles')->insert($article + [
            'author_id' => $authorId,
            'timestamp' => time(),
        ]);
        $articleId = (int) $this->db->insertID();
        if (!$inserted || $articleId <= 0) {
            throw new RuntimeException((string) lang('News.articleSaveFailed'));
        }

        $this->cache->invalidateArticle($articleId);
        $this->cache->invalidateCollection();

        return $articleId;
    }

    /** @param array<string, mixed> $article */
    public function updateForAdministration(int $id, array $article): bool
    {
        $updated = $this->db->table('articles')->where('id', $id)->update($article);
        if ($updated) {
            $this->cache->invalidateArticle($id);
            $this->cache->invalidateCollection();
        }

        return $updated;
    }

    public function deleteForAdministration(int $id): bool
    {
        $deleted = $this->db->table('articles')->where('id', $id)->delete();
        if ($deleted) {
            $this->cache->invalidateArticle($id);
            $this->cache->invalidateCollection();
        }

        return $deleted;
    }

    /** @param array<string, mixed> $row */
    private function articleFromRow(array $row, string $locale, array $authors): NewsArticle
    {
        $authorId = max(0, (int) ($row['author_id'] ?? 0));

        return new NewsArticle(
            (int) $row['id'],
            (int) $row['timestamp'],
            (int) $row['comments'],
            JsonTranslations::value((string) ($row['headline'] ?? ''), $locale),
            JsonTranslations::value((string) ($row['content'] ?? ''), $locale),
            $authorId,
            $authors[$authorId] ?? '',
            max(0, min((int) ($row['type'] ?? 0), 2)),
            is_string($row['type_content'] ?? null) ? $row['type_content'] : '',
        );
    }

    /**
     * @param list<array<string, mixed>> $articles
     * @return array<int, string>
     */
    private function authors(array $articles): array
    {
        $ids = array_values(array_unique(array_filter(array_map(
            static fn (array $article): int => max(0, (int) ($article['author_id'] ?? 0)),
            $articles,
        ))));
        if ($ids === []) {
            return [];
        }

        $rows = $this->db->table('account_data')
            ->whereIn('id', $ids)
            ->get()
            ->getResultArray();
        $authors = [];
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            $nickname = trim((string) ($row['nickname'] ?? ''));
            if ($id > 0 && $nickname !== '') {
                $authors[$id] = $nickname;
            }
        }

        return $authors;
    }

    /** @return array<int, string> */
    private function normalizeAuthors(mixed $authors): array
    {
        if (!is_array($authors)) {
            return [];
        }

        $normalized = [];
        foreach ($authors as $id => $name) {
            $accountId = is_int($id) ? $id : 0;
            if ($accountId > 0 && is_string($name) && $name !== '') {
                $normalized[$accountId] = $name;
            }
        }

        return $normalized;
    }
}
