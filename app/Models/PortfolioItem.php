<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table "portfolio_items" of the C# schema (same name and columns). */
class PortfolioItem extends Model
{
    use HasUuids;

    protected $table = 'portfolio_items';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'created_at' => 'datetime',
        'year' => 'integer',
    ];

    public const TYPES = ['Project', 'Capstone', 'Design', 'Publication', 'Award', 'Other'];
    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
}
