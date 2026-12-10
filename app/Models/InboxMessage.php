<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Table "InboxMessages" of the C# schema (same name and columns). */
class InboxMessage extends Model
{
    use HasUuids;

    protected $table = 'InboxMessages';
    protected $primaryKey = 'Id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'CreatedAt' => 'datetime',
    ];
}
