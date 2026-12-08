<?php

declare(strict_types=1);

namespace Modules\Levelup\Domain;

enum LevelupFailureReason: string
{
    case InvalidRequest = 'invalidRequest';
    case Busy = 'busy';
    case RealmMissing = 'realmMissing';
    case EmulatorUnsupported = 'emulatorUnsupported';
    case AccountMissing = 'accountMissing';
    case CharacterMissing = 'characterMissing';
    case CharacterOnline = 'characterOnline';
    case InvalidPlan = 'invalidPlan';
    case LevelAlreadyReached = 'levelAlreadyReached';
    case CannotAfford = 'cannotAfford';
    case ConsoleUnavailable = 'consoleUnavailable';
    case CommandNotApplied = 'commandNotApplied';
    case PersistenceFailed = 'persistenceFailed';
}
