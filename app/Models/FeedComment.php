<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Table "feed_comments" of the C# schema (same name and columns). */
class FeedComment extends Model
{
    use HasUuids;

    protected $table = 'feed_comments';
    protected $primaryKey = 'Id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'CreatedAt' => 'datetime',
        'Hidden' => 'boolean',
    ];
}
