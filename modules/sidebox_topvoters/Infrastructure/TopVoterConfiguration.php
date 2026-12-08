<?php

declare(strict_types=1);

namespace Modules\SideboxTopvoters\Infrastructure;

final readonly class TopVoterConfiguration
{
    public function __construct(
        public int $limit,
        public int $cacheSeconds,
    ) {
    }
}
