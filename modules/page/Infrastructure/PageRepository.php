<?php

namespace Modules\Page\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use FusionGen\Localization\JsonTranslations;
use Modules\Page\Domain\CustomPage;
use RuntimeException;

/** Native reader for the existing CMS `pages` records. */
final class PageRepository
{
    private const CACHE_KEY_PREFIX = 'page_record_v1_';
    private const CACHE_TTL = 300;

    public function __construct(
        private readonly BaseConnection $db,
        private readonly CacheInterface $cache,
    ) {
    }

    public function findByIdentifier(string $identifier, string $locale): ?CustomPage
    {
        $row = $this->cachedRow($identifier);
        if ($row === null) {
            return null;
        }

        $permission = trim((string) ($row['permission'] ?? ''));

        return new CustomPage(
            (int) $row['id'],
            (string) $row['identifier'],
            $this->localized((string) ($row['name'] ?? ''), $locale),
            $this->localized((string) ($row['content'] ?? ''), $locale),
            $permission !== '',
            $permission,
        );
    }

    /** @return list<array<string, mixed>> */
    public function allForAdministration(): array
    {
        return $this->db->table('pages')
            ->select('id, identifier, name, permission')
            ->orderBy('id', 'DESC')
            ->limit(500)
            ->get()
            ->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function findForAdministration(int $id): ?array
    {
        return $this->db->table('pages')->where('id', $id)->limit(1)->get()->getRowArray();
    }

    public function identifierExists(string $identifier, ?int $exceptId = null): bool
    {
        $query = $this->db->table('pages')->where('identifier', $identifier);
        if ($exceptId !== null) {
            $query->where('id !=', $exceptId);
        }

        return $query->countAllResults() > 0;
    }

    /** @param array<string, mixed> $page */
    public function createForAdministration(array $page): int
    {
        $inserted = $this->db->table('pages')->insert($page);
        $pageId = (int) $this->db->insertID();
        if (!$inserted || $pageId <= 0) {
            throw new RuntimeException((string) lang('Page.saveFailed'));
        }
        $this->invalidate((string) ($page['identifier'] ?? ''));

        return $pageId;
    }

    /** @param array<string, mixed> $page */
    public function updateForAdministration(int $id, array $page): bool
    {
        $existing = $this->findForAdministration($id);
        $updated = $this->db->table('pages')->where('id', $id)->update($page);
        if ($updated) {
            $this->invalidate((string) ($existing['identifier'] ?? ''));
            $this->invalidate((string) ($page['identifier'] ?? ''));
        }

        return $updated;
    }

    public function deleteForAdministration(int $id): bool
    {
        $existing = $this->findForAdministration($id);
        $deleted = $this->db->table('pages')->where('id', $id)->delete()
            && $this->db->affectedRows() === 1;
        if ($deleted) {
            $this->invalidate((string) ($existing['identifier'] ?? ''));
        }

        return $deleted;
    }

    private function localized(string $value, string $locale): string
    {
        return JsonTranslations::value($value, $locale);
    }

    public function localizedTitle(string $value, string $locale): string
    {
        return $this->localized($value, $locale);
    }

    /** @return array<string, mixed>|null */
    private function cachedRow(string $identifier): ?array
    {
        $key = self::CACHE_KEY_PREFIX . hash('sha256', $identifier);
        $cached = $this->cache->get($key);
        if (is_array($cached) && array_key_exists('row', $cached)) {
            return is_array($cached['row']) ? $cached['row'] : null;
        }

        $row = $this->db->table('pages')
            ->select('*')
            ->where('identifier', $identifier)
            ->limit(1)
            ->get()
            ->getRowArray();
        $row = is_array($row) ? $row : null;
        if ($row === null || trim((string) ($row['permission'] ?? '')) === '') {
            $this->cache->save($key, ['row' => $row], self::CACHE_TTL);
        }

        return $row;
    }

    private function invalidate(string $identifier): void
    {
        $identifier = trim($identifier);
        if ($identifier !== '') {
            $this->cache->delete(self::CACHE_KEY_PREFIX . hash('sha256', $identifier));
        }
    }
}
