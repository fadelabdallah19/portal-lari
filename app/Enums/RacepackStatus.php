<?php

namespace App\Enums;

enum RacepackStatus: string
{
    case Paid = 'paid';
    case Prepared = 'prepared';
    case Ready = 'ready';
    case Collected = 'collected';
}
