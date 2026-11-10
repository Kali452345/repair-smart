<?php

namespace App\Enums;

enum DeviceLockState: string
{
    case Unknown = 'unknown';
    case Locked = 'locked';
    case Unlocked = 'unlocked';
}
