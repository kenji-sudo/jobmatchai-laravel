<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table "feed_reports" of the C# schema (same name and columns). */
class FeedReport extends Model
{
    use HasUuids;

    protected $table = 'feed_reports';
    protected $primaryKey = 'Id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'CreatedAt' => 'datetime',
        'Resolved' => 'boolean',
    ];

    public function post(): BelongsTo { return $this->belongsTo(FeedPost::class, 'PostId'); }
}
