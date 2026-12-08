<?php

declare(strict_types=1);

namespace Modules\Teleport\Domain;

enum TeleportFailureReason: string
{
    case AccountMissing = 'accountMissing';
    case CannotAfford = 'cantAfford';
    case CharacterMissing = 'characterMissing';
    case CharacterOnline = 'mustBeOffline';
    case EmulatorUnsupported = 'emulatorUnsupported';
    case InvalidFaction = 'wrongFaction';
    case InvalidRequest = 'invalidRequest';
    case LevelTooLow = 'levelTooLow';
    case LocationMissing = 'locationMissing';
    case PersistenceFailed = 'persistenceFailed';
}
