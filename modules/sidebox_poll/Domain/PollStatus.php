<?php

declare(strict_types=1);

namespace Modules\SideboxPoll\Domain;

enum PollStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Closed = 'closed';
}
