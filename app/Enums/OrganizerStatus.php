<?php

namespace App\Enums;

enum OrganizerStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Revision = 'revision';
}
