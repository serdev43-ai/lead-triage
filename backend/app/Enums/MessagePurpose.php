<?php

namespace App\Enums;

enum MessagePurpose: string
{
    case Acknowledgement = 'acknowledgement';
    case ManagerAlert = 'manager_alert';
}
