<?php

namespace Modules\Vote\Infrastructure;

use RuntimeException;

final class VoteConfiguration
{
    /** @param array<string, mixed> $values */
    public function __construct(array $values)
    {
        if (
            !is_bool($values['vote_ip_lock'] ?? null)
            || !is_bool($values['delete_old_votes'] ?? null)
        ) {
            throw new RuntimeException('Vote configuration is invalid.');
        }

        $this->ipLock = $values['vote_ip_lock'];
        $this->deleteOldVotes = $values['delete_old_votes'];
    }

    public readonly bool $ipLock;
    public readonly bool $deleteOldVotes;
}
