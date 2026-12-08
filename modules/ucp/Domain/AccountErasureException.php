<?php

declare(strict_types=1);

namespace Modules\Ucp\Domain;

use RuntimeException;
use Throwable;

final class AccountErasureException extends RuntimeException
{
    public const CHARACTERS_ONLINE = 'characters_online';
    public const REALM_UNAVAILABLE = 'realm_unavailable';
    public const SCHEMA_UNSUPPORTED = 'schema_unsupported';
    public const OPERATION_FAILED = 'operation_failed';

    public function __construct(
        public readonly string $reason,
        ?Throwable $previous = null,
    ) {
        parent::__construct('The account could not be erased.', 0, $previous);
    }
}
