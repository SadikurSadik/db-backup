<?php

namespace App\Enums;

enum BackupTrigger: string
{
    case Scheduled = 'scheduled';
    case Manual = 'manual';
}
