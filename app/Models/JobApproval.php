<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Table "JobApprovals" of the C# schema (same name and columns). */
class JobApproval extends Model
{
    use HasUuids;

    protected $table = 'JobApprovals';
    protected $primaryKey = 'JobId';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'Approved' => 'boolean',
        'ReviewedAt' => 'datetime',
    ];
}
