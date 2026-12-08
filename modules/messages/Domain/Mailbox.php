<?php

declare(strict_types=1);

namespace Modules\Messages\Domain;

enum Mailbox: string
{
    case Inbox = 'inbox';
    case Sent = 'sent';
}
