<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table "employment_histories" of the C# schema (same name and columns). */
class EmploymentHistory extends Model
{
    use HasUuids;

    protected $table = 'employment_histories';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_current' => 'boolean',
    ];

    public function alumnus(): BelongsTo { return $this->belongsTo(Alumnus::class, 'alumni_id'); }
}
