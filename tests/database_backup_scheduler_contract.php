<?php
declare(strict_types=1);

require __DIR__ . '/database_backups_contract.php';
require __DIR__ . '/../modules/admin/Services/DatabaseBackupScheduler.php';
$temp = sys_get_temp_dir() . '/fusiongen-backup-scheduler-' . bin2hex(random_bytes(6));
mkdir($temp, 0700);
$store = new Modules\Admin\Services\DatabaseBackupStore($temp . '/backups', $temp);
$now = 1800000000;
$jobs = new class {
    public int $checks = 0;
    public int $runs = 0;
    public bool $due = true;
    public bool $busy = false;
    public function run(bool $dry = false, int $limit = PHP_INT_MAX): array {
        if ($dry) $this->checks++;
        else { check($limit === 1, 'A background request must attempt only one database.'); $this->runs++; }
        return ['busy' => $this->busy, 'due' => $this->due ? ['fixture'] : []];
    }
};
$scheduler = new Modules\Admin\Services\DatabaseBackupScheduler($store, static fn () => $jobs, str_repeat('s', 32), static function () use (&$now): int { return $now; });
try {
    $ticket = $scheduler->ticket();
    check(is_string($ticket) && $scheduler->ticket() === $ticket && $jobs->checks === 1, 'Pending ticket was not reused cheaply.');
    check(!$scheduler->claim($ticket . 'a') && !$scheduler->claim(str_repeat('0', 100)), 'Forged ticket accepted.');
    $lock = $store->lock('background.lock');
    check($scheduler->ticket() === null && !$scheduler->claim($ticket), 'Parallel ticket operations were not excluded.');
    flock($lock, LOCK_UN); fclose($lock);
    check($scheduler->claim($ticket) && !$scheduler->claim($ticket), 'Ticket was not one-time.');
    check($scheduler->ticket() === null && $jobs->checks === 1, 'Minute throttle bypassed.');
    $scheduler->process(); check($jobs->runs === 1, 'Claimed worker did not run.');
    $now += 60;
    $second = $scheduler->ticket();
    check($second !== $ticket && !$scheduler->claim($ticket), 'Old ticket became reusable.');
    $now += 121;
    check(!$scheduler->claim($second), 'Expired ticket accepted.');
    $jobs->due = false;
    check($scheduler->ticket() === null, 'No work still produced a capability.');
    $checks = $jobs->checks;
    $scheduler->ticket(); check($jobs->checks === $checks, 'Empty queue checks not throttled.');
    $now += 60; $jobs->due = true; $jobs->busy = true;
    check($scheduler->ticket() === null, 'Busy worker produced another dispatch.');
    $policies = new Modules\Admin\Services\DatabaseBackupPolicies($store, []);
    $settings = [];
    foreach ($catalog->all() as $target) $settings[$target['id']] = ['enabled' => true, 'interval_minutes' => 60, 'max_keep' => 2];
    $policies->save($settings, $catalog->all());
    $fair = new Modules\Admin\Services\DatabaseBackupService($catalog, $store, $policies,
        static function (array $config, array $policy, Modules\Admin\Services\DatabaseBackupStore $store, string $name): void {
            if ($config['database'] === 'cms') throw new RuntimeException('fixture failure');
            $handle = $store->create($name); fwrite($handle, 'SELECT 1;'); fclose($handle);
        }, str_repeat('f', 32));
    check(count($fair->run(false, 1)['failed']) === 1, 'Fixture first failure did not happen.');
    $completed = [];
    for ($i = 0; $i < 3; $i++) $completed = array_merge($completed, $fair->run(false, 1)['completed']);
    check(count(array_unique($completed)) === 3, 'One failing database starved other background targets.');
    echo "No-cron backup scheduler contract passed: throttling, HMAC, expiry, one-use, lock and one-target worker.\n";
} finally {
    foreach (glob($temp . '/backups/*') ?: [] as $file) if (is_file($file)) unlink($file);
    foreach (glob($temp . '/backups/.*') ?: [] as $file) if (is_file($file)) unlink($file);
    rmdir($temp . '/backups'); rmdir($temp);
}
