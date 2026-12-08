<?php

namespace Modules\Donate\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use Modules\Donate\Domain\DonationPackage;

/** Operator-managed point packages stored in the established paypal_donate value table. */
final class DonationPackageRepository
{
    private const CACHE_KEY = 'donation_package_rows_v1';
    private const CACHE_TTL = 300;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return list<DonationPackage> */
    public function all(): array
    {
        $packages = [];
        foreach ($this->rows() as $row) {
            try {
                $packages[] = $this->package($row);
            } catch (InvalidArgumentException) {
                log_message('error', 'Invalid donation package ignored: {id}', [
                    'id' => (string) ($row['id'] ?? ''),
                ]);
            }
        }
        usort(
            $packages,
            static fn (
                DonationPackage $left,
                DonationPackage $right,
            ): int => $left->amountMinor <=> $right->amountMinor,
        );

        return $packages;
    }

    public function find(int $id): ?DonationPackage
    {
        if ($id <= 0) {
            return null;
        }
        $row = null;
        foreach ($this->rows() as $candidate) {
            if ((int) ($candidate['id'] ?? 0) === $id) {
                $row = $candidate;

                break;
            }
        }
        if ($row === null) {
            return null;
        }
        try {
            return $this->package($row);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    public function create(string $price, int $points): int
    {
        $amountMinor = $this->minorUnits($price);
        if ($points <= 0 || $points > 100000000) {
            throw new InvalidArgumentException('Donation points are invalid.');
        }
        $this->database->table('paypal_donate')->insert([
            'price' => $this->decimalAmount($amountMinor),
            'tax' => '0.00',
            'points' => $points,
        ]);
        $this->cache->delete(self::CACHE_KEY);

        return (int) $this->database->insertID();
    }

    public function update(int $id, string $price, int $points): bool
    {
        if ($id <= 0 || $points <= 0 || $points > 100000000) {
            throw new InvalidArgumentException('Donation package values are invalid.');
        }
        $amountMinor = $this->minorUnits($price);
        $this->database->table('paypal_donate')->where('id', $id)->update([
            'price' => $this->decimalAmount($amountMinor),
            'points' => $points,
        ]);
        $this->cache->delete(self::CACHE_KEY);

        return $this->database->affectedRows() === 1 || $this->find($id) !== null;
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $this->database->table('paypal_donate')->where('id', $id)->delete();
        $deleted = $this->database->affectedRows() === 1;
        if ($deleted) {
            $this->cache->delete(self::CACHE_KEY);
        }

        return $deleted;
    }

    /** @param array<string, mixed> $row */
    private function package(array $row): DonationPackage
    {
        return new DonationPackage(
            (int) ($row['id'] ?? 0),
            $this->minorUnits((string) ($row['price'] ?? '')),
            (int) ($row['points'] ?? 0),
        );
    }

    private function minorUnits(string $price): int
    {
        $price = trim($price);
        if (preg_match('/^(0|[1-9]\d{0,7})(?:[.,](\d{1,2}))?$/', $price, $matches) !== 1) {
            throw new InvalidArgumentException('Donation price is invalid.');
        }
        $minor = ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '', 2, '0');
        if ($minor <= 0 || $minor > 9999999999) {
            throw new InvalidArgumentException('Donation price is outside the allowed range.');
        }

        return $minor;
    }

    private function decimalAmount(int $minor): string
    {
        return sprintf('%d.%02d', intdiv($minor, 100), $minor % 100);
    }

    /** @return list<array<string, mixed>> */
    private function rows(): array
    {
        $cached = $this->cache->get(self::CACHE_KEY);
        if (is_array($cached)) {
            return array_values(array_filter($cached, 'is_array'));
        }

        $rows = $this->database->table('paypal_donate')
            ->select('*')
            ->get()
            ->getResultArray();
        $this->cache->save(self::CACHE_KEY, $rows, self::CACHE_TTL);

        return $rows;
    }
}
