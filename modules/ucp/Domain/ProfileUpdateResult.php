<?php

namespace Modules\Ucp\Domain;

enum ProfileUpdateResult: string
{
    case Updated = 'updated';
    case NicknameTaken = 'nickname_taken';
    case Failed = 'failed';
}
