<?php

namespace App\Enums;

enum ReceiverType: string
{
    case Self = 'self';
    case Proxy = 'proxy';
}
