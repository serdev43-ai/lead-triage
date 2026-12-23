<?php

namespace App\Enums;

enum LeadSource: string
{
    case Telegram = 'telegram';
    case Email = 'email';
    case Web = 'web';
}
