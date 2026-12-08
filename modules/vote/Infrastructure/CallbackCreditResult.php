<?php

namespace Modules\Vote\Infrastructure;

enum CallbackCreditResult
{
    case Credited;
    case Duplicate;
    case Rejected;
}
