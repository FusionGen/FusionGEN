<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use InvalidArgumentException;

final class DatabaseBackupPolicies
{
    public function __construct(private readonly DatabaseBackupStore $store, private readonly array $legacy) {}

    public function all(array $targets): array
    {
        $saved = $this->store->read('policies.json');
        $result = [];
        foreach ($targets as $target) {
            $cms = $target['cms'];
            $default = ['enabled' => $cms && ($this->legacy['automatic'] ?? true),
                'interval_minutes' => $cms ? max(1, (int) ($this->legacy['interval_hours'] ?? 12)) * 60 : 1440,
                'max_keep' => $cms ? max(1, (int) ($this->legacy['max_keep'] ?? 6)) : 6];
            $result[$target['id']] = self::validate($saved[$target['id']] ?? $default);
        }
        return $result;
    }

    public static function validate(array $input): array
    {
        foreach (['interval_minutes' => 525600, 'max_keep' => 1000] as $key => $max) {
            if ((!is_int($input[$key] ?? null) && !is_string($input[$key] ?? null))
                || filter_var($input[$key], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]]) === false) {
                throw new InvalidArgumentException('backup_policy_invalid');
            }
        }
        if (!in_array($input['enabled'] ?? null, [true, false, '1', '0', 1, 0, null], true)) throw new InvalidArgumentException('backup_policy_invalid');
        // Old policy files/forms may still contain lock_tables. Ignore it; no migration or global lock is needed.
        return ['enabled' => in_array($input['enabled'] ?? false, [true, '1', 1], true),
            'interval_minutes' => (int) $input['interval_minutes'], 'max_keep' => (int) $input['max_keep']];
    }

    public function save(array $input, array $targets): void
    {
        $ids = array_column($targets, 'id');
        if (array_diff(array_keys($input), $ids) !== [] || count($input) !== count($ids)) throw new InvalidArgumentException('backup_policy_invalid');
        $validated = [];
        foreach ($ids as $id) {
            if (!is_array($input[$id] ?? null)) throw new InvalidArgumentException('backup_policy_invalid');
            $validated[$id] = self::validate($input[$id]);
        }
        $lock = $this->store->lock('policies.lock', true);
        try { $this->store->write('policies.json', $validated); } finally { flock($lock, LOCK_UN); fclose($lock); }
    }
}
