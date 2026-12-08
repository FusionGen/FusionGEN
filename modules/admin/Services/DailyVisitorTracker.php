<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use CodeIgniter\HTTP\IncomingRequest;
use Modules\Admin\Infrastructure\VisitorStatisticsRepository;
use RuntimeException;

/** Records one pseudonymous visit per IP and day without persisting the IP. */
final class DailyVisitorTracker
{
    public function __construct(
        private readonly VisitorStatisticsRepository $statistics,
        private readonly string $secret,
    ) {
    }

    public function track(IncomingRequest $request): void
    {
        if (
            strtoupper($request->getMethod()) !== 'GET'
            || $request->isAJAX()
            || !str_contains(strtolower($request->getHeaderLine('Accept')), 'text/html')
        ) {
            return;
        }
        if (strlen($this->secret) < 32) {
            throw new RuntimeException('Visitor statistics require a valid encryption key.');
        }

        $packedAddress = inet_pton($request->getIPAddress());
        if (!is_string($packedAddress)) {
            return;
        }

        $now = time();
        $this->statistics->record(
            date('Y-m-d', $now),
            hash_hmac('sha256', $packedAddress, $this->secret),
            $now,
        );
    }
}
