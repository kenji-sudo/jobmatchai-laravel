<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table "feed_posts" of the C# schema (same name and columns). */
class FeedPost extends Model
{
    use HasUuids;

    protected $table = 'feed_posts';
    protected $primaryKey = 'Id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'CreatedAt' => 'datetime',
        'Hidden' => 'boolean',
    ];

    public function author(): BelongsTo { return $this->belongsTo(User::class, 'AuthorUserId'); }
    public function employer(): BelongsTo { return $this->belongsTo(Employer::class, 'EmployerId'); }
    public function job(): BelongsTo { return $this->belongsTo(JobPosting::class, 'JobId'); }
    public function comments(): HasMany { return $this->hasMany(FeedComment::class, 'PostId')->orderBy('CreatedAt'); }
    public function reactions(): HasMany { return $this->hasMany(FeedReaction::class, 'PostId'); }
}
