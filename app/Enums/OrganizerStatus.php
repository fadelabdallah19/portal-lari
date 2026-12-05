<?php

namespace App\Enums;

enum OrganizerStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Revision = 'revision';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu verifikasi',
            self::Verified => 'Terverifikasi',
            self::Revision => 'Perlu revisi',
            self::Rejected => 'Ditolak',
        };
    }
}
