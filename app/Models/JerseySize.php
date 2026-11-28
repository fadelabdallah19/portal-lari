<?php

namespace App\Models;

use Database\Factories\JerseySizeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['size', 'sort_order'])]
class JerseySize extends Model
{
    /** @use HasFactory<JerseySizeFactory> */
    use HasFactory;
}
