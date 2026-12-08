<?php

declare(strict_types=1);

namespace Modules\SideboxPoll\Domain;

enum PollVoteResult: string
{
    case Success = 'success';
    case AlreadyVoted = 'already_voted';
    case Invalid = 'invalid';
    case Unavailable = 'unavailable';
}
