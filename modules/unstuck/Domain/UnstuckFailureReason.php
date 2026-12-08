<?php

declare(strict_types=1);

namespace Modules\Unstuck\Domain;

enum UnstuckFailureReason: string
{
    case InvalidRequest = 'invalidRequest';
    case RealmMissing = 'realmMissing';
    case EmulatorUnsupported = 'emulatorUnsupported';
    case AccountMissing = 'accountMissing';
    case CharacterMissing = 'characterMissing';
    case CharacterOnline = 'characterOnline';
    case HomeLocationMissing = 'homeLocationMissing';
    case CannotAfford = 'cannotAfford';
    case PersistenceFailed = 'persistenceFailed';
}
