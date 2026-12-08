<?php

namespace FusionGen\Authentication;

/** Production stores can increment a failure without a read/write race. */
interface AtomicLoginAttemptStore extends LoginAttemptStore
{
    public function recordFailure(
        string $ipHash,
        int $threshold,
        int $blockDuration,
        int $now,
    ): void;
}
