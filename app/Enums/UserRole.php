<?php

namespace App\Enums;

enum UserRole: string
{
    case Runner = 'runner';
    case Organizer = 'organizer';
    case Staff = 'staff';
    case Admin = 'admin';
}
