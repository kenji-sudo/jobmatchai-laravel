<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Table "feed_reactions" of the C# schema (same name and columns). */
class FeedReaction extends Model
{
    protected $table = 'feed_reactions';
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'CreatedAt' => 'datetime',
    ];
}
