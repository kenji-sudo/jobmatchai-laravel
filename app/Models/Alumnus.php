<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table "alumni" of the C# schema (same name and columns). */
class Alumnus extends Model
{
    use HasUuids;

    protected $table = 'alumni';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'graduation_year' => 'date',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function employment(): HasMany { return $this->hasMany(EmploymentHistory::class, 'alumni_id'); }
}
