<?php

namespace App\Enums;

enum MessageStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Demo = 'demo';
    case Skipped = 'skipped';
    case Failed = 'failed';
}
