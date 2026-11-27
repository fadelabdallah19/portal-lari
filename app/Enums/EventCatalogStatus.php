<?php

namespace App\Enums;

enum EventCatalogStatus: string
{
    case ComingSoon = 'coming_soon';
    case EarlyBird = 'early_bird';
    case Open = 'open';
    case SoldOut = 'sold_out';
    case Closed = 'closed';
    case Finished = 'finished';

    public function label(): string
    {
        return match ($this) {
            self::ComingSoon => 'Segera dibuka',
            self::EarlyBird => 'Early bird',
            self::Open => 'Dibuka',
            self::SoldOut => 'Kuota penuh',
            self::Closed => 'Ditutup',
            self::Finished => 'Selesai',
        };
    }
}
