<?php

namespace App\Enums;

enum LeadStatus: string
{
    case Received = 'received';
    case NeedsReview = 'needs_review';
    case Open = 'open';
    case Taken = 'taken';
    case Snoozed = 'snoozed';
    case Closed = 'closed';
    case Spam = 'spam';
}
