<?php

namespace App\Enums;

enum EventStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Revision = 'revision';
    case Published = 'published';
    case Closed = 'closed';
    case Finished = 'finished';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Menunggu review',
            self::Revision => 'Perlu revisi',
            self::Published => 'Tayang',
            self::Closed => 'Ditutup',
            self::Finished => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
