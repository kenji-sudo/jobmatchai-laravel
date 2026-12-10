<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Table "EmployerVerifications" of the C# schema (same name and columns). */
class EmployerVerification extends Model
{
    use HasUuids;

    protected $table = 'EmployerVerifications';
    protected $primaryKey = 'EmployerId';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'Verified' => 'boolean',
        'ReviewedAt' => 'datetime',
    ];
}
