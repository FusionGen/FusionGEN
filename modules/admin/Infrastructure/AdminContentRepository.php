<?php

namespace Modules\Admin\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/** Persists operator-managed navigation, sideboxes and slider content. */
final class AdminContentRepository
{
    public function __construct(
        private readonly BaseConnection $database,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function menu(): array
    {
        return $this->database->table('menu')
            ->select('*')
            ->orderBy('order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /** @param array<string, mixed> $values */
    public function saveMenu(?int $id, array $values, bool $restricted): int
    {
        $menuId = 0;
        $this->transaction(function () use ($id, $values, $restricted, &$menuId): void {
            $menuId = $this->saveOrdered('menu', $id, $values + [
                'rank' => $this->lowestRankId(),
                'specific_rank' => 0,
            ]);
            $this->setPlacementPermission('menu', 'menu', $menuId, $restricted);
        });
        $this->cache->delete('theme_navigation_rows');

        return $menuId;
    }

    public function deleteMenu(int $id): void
    {
        $this->transaction(function () use ($id): void {
            $this->assertExists('menu', $id);
            $children = $this->database->table('menu')->select('id')->where('dropdown_id', $id)->get()->getResultArray();
            foreach ($children as $child) {
                $this->deletePlacementPermission('menu', (int) $child['id']);
            }
            $this->deletePlacementPermission('menu', $id);
            $this->database->table('menu')->where('dropdown_id', $id)->delete();
            $this->database->table('menu')->where('id', $id)->delete();
            $this->normalizeOrder('menu');
        });
        $this->cache->delete('theme_navigation_rows');
    }

    /** @return list<array<string, mixed>> */
    public function sideboxes(): array
    {
        return $this->database->table('sideboxes AS placement')
            ->select('placement.id, placement.type, placement.displayName, placement.permission, placement.order, custom.content')
            ->join('sideboxes_custom AS custom', 'custom.sidebox_id = placement.id', 'left')
            ->orderBy('placement.order', 'ASC')
            ->orderBy('placement.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /** @param array<string, mixed> $values */
    public function saveSidebox(?int $id, array $values, string $content, bool $restricted): int
    {
        $sideboxId = 0;
        $this->transaction(function () use ($id, $values, $content, $restricted, &$sideboxId): void {
            $sideboxId = $this->saveOrdered('sideboxes', $id, $values + [
                'rank_needed' => $this->lowestRankId(),
            ]);
            $this->setPlacementPermission('sideboxes', 'sidebox', $sideboxId, $restricted);
            $custom = $this->database->table('sideboxes_custom');
            if ($content === '') {
                $custom->where('sidebox_id', $sideboxId)->delete();

                return;
            }
            $existing = $custom->where('sidebox_id', $sideboxId)->countAllResults() > 0;
            $existing
                ? $this->database->table('sideboxes_custom')->where('sidebox_id', $sideboxId)->update(['content' => $content])
                : $this->database->table('sideboxes_custom')->insert(['sidebox_id' => $sideboxId, 'content' => $content]);
        });
        $this->cache->delete('sidebox_placement_rows');
        $this->cache->delete('sidebox_custom_content_rows_v1');

        return $sideboxId;
    }

    public function deleteSidebox(int $id): void
    {
        $this->transaction(function () use ($id): void {
            $this->assertExists('sideboxes', $id);
            $this->deletePlacementPermission('sidebox', $id);
            $this->database->table('sideboxes')->where('id', $id)->delete();
            $this->normalizeOrder('sideboxes');
        });
        $this->cache->delete('sidebox_placement_rows');
        $this->cache->delete('sidebox_custom_content_rows_v1');
    }

    /** @return list<array<string, mixed>> */
    public function slides(): array
    {
        return $this->database->table('image_slider')
            ->select('id, image, link, header, body, footer, order')
            ->orderBy('order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /** @param array<string, mixed> $values */
    public function saveSlide(?int $id, array $values): int
    {
        $slideId = $this->saveOrdered('image_slider', $id, $values);
        $this->cache->delete('theme_slider_rows');

        return $slideId;
    }

    public function deleteSlide(int $id): void
    {
        $this->deleteOrdered('image_slider', $id);
        $this->cache->delete('theme_slider_rows');
    }

    public function move(string $collection, int $id, string $direction): void
    {
        $table = match ($collection) {
            'menu' => 'menu',
            'sideboxes' => 'sideboxes',
            'slides' => 'image_slider',
            default => throw new RuntimeException('Unknown ordered collection.'),
        };
        $this->transaction(function () use ($table, $id, $direction): void {
            $columns = $table === 'menu'
                ? 'id, order, side, dropdown_id'
                : 'id, order';
            $row = $this->database->table($table)->select($columns)->where('id', $id)->get()->getRowArray();
            if (!is_array($row)) {
                throw new RuntimeException('The ordered item does not exist.');
            }
            $comparison = $direction === 'up' ? '<' : '>';
            $ordering = $direction === 'up' ? 'DESC' : 'ASC';
            $targetBuilder = $this->database->table($table)
                ->select('id, order')
                ->where('order ' . $comparison, (int) $row['order']);
            if ($table === 'menu') {
                $targetBuilder->where('side', (string) $row['side']);
                if ($row['dropdown_id'] === null || (int) $row['dropdown_id'] === 0) {
                    $targetBuilder->groupStart()
                        ->where('dropdown_id', null)
                        ->orWhere('dropdown_id', 0)
                        ->groupEnd();
                } else {
                    $targetBuilder->where('dropdown_id', (int) $row['dropdown_id']);
                }
            }
            $target = $targetBuilder
                ->orderBy('order', $ordering)
                ->limit(1)
                ->get()
                ->getRowArray();
            if (!is_array($target)) {
                return;
            }
            $this->database->table($table)->where('id', (int) $row['id'])->update(['order' => (int) $target['order']]);
            $this->database->table($table)->where('id', (int) $target['id'])->update(['order' => (int) $row['order']]);
        });
        $this->cache->delete(match ($collection) {
            'menu' => 'theme_navigation_rows',
            'sideboxes' => 'sidebox_placement_rows',
            'slides' => 'theme_slider_rows',
        });
    }

    /** @param array<string, mixed> $values */
    private function saveOrdered(string $table, ?int $id, array $values): int
    {
        if ($id !== null) {
            $this->assertExists($table, $id);
            $updated = $this->database->table($table)->where('id', $id)->update($values);
            if (!$updated) {
                throw new RuntimeException('The item could not be updated.');
            }

            return $id;
        }

        $maximum = $this->database->table($table)->selectMax('order', 'maximum')->get()->getRowArray();
        $values['order'] = max(0, (int) ($maximum['maximum'] ?? 0)) + 1;
        if (!$this->database->table($table)->insert($values)) {
            throw new RuntimeException('The item could not be created.');
        }

        return (int) $this->database->insertID();
    }

    private function deleteOrdered(string $table, int $id): void
    {
        $this->transaction(function () use ($table, $id): void {
            $this->assertExists($table, $id);
            $this->database->table($table)->where('id', $id)->delete();
            $this->normalizeOrder($table);
        });
    }

    private function normalizeOrder(string $table): void
    {
        $rows = $this->database->table($table)->select('id')->orderBy('order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        foreach ($rows as $index => $row) {
            $this->database->table($table)->where('id', (int) $row['id'])->update(['order' => $index + 1]);
        }
    }

    private function assertExists(string $table, int $id): void
    {
        if (
            $id <= 0
            || $this->database->table($table)->where('id', $id)->countAllResults() !== 1
        ) {
            throw new RuntimeException('The ordered item does not exist.');
        }
    }

    private function lowestRankId(): int
    {
        $row = $this->database->table('ranks')->selectMin('id', 'id')->get()->getRowArray();

        return max(1, (int) ($row['id'] ?? 1));
    }

    private function setPlacementPermission(string $table, string $module, int $id, bool $restricted): void
    {
        if (!$restricted) {
            $this->database->table($table)->where('id', $id)->update(['permission' => '']);
            $this->deletePlacementPermission($module, $id);

            return;
        }
        $this->database->table($table)->where('id', $id)->update([
            'permission' => (string) $id,
        ]);
    }

    private function deletePlacementPermission(string $module, int $id): void
    {
        $name = (string) $id;
        $this->database->table('acl_group_permissions')
            ->where(['module' => $module, 'permission_name' => $name])
            ->delete();
    }

    private function transaction(callable $operation): void
    {
        $this->database->transException(true)->transStart();
        $operation();
        $this->database->transComplete();
    }
}
