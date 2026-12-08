<?php

declare(strict_types=1);

namespace Modules\Messages\Domain;

use RuntimeException;

final class MessageRateLimitException extends RuntimeException
{
}
