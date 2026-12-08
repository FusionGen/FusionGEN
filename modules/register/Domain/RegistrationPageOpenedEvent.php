<?php

declare(strict_types=1);

namespace Modules\Register\Domain;

use InvalidArgumentException;

/** Safe, immutable context for the public registration page event. */
final class RegistrationPageOpenedEvent
{
    public function __construct(public readonly string $locale)
    {
        if (!preg_match('/\A[a-z]{2}(?:-[A-Z]{2})?\z/D', $locale)) {
            throw new InvalidArgumentException('Registration-page locale is invalid.');
        }
    }
}
