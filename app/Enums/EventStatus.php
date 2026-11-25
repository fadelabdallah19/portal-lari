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
}
