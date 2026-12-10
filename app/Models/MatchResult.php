<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table "match_results" of the C# schema (same name and columns). */
class MatchResult extends Model
{
    use HasUuids;

    protected $table = 'match_results';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'match_score' => 'float',
        'employability_score' => 'float',
        'generated_at' => 'datetime',
        'was_viewed' => 'boolean',
        'was_applied' => 'boolean',
        'was_hired' => 'boolean',
        'hire_date' => 'datetime',
    ];

    public function job(): BelongsTo { return $this->belongsTo(JobPosting::class, 'job_posting_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class, 'student_id'); }
}
