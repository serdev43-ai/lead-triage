<?php

namespace App\Enums;

enum LeadType: string
{
    case Sales = 'sales';
    case Support = 'support';
    case Partnership = 'partnership';
    case Spam = 'spam';
}
