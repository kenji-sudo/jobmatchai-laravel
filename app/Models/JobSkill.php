<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table "job_skills" of the C# schema (same name and columns). */
class JobSkill extends Model
{
    use HasUuids;

    protected $table = 'job_skills';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'is_required' => 'boolean',
        'min_proficiency_level' => 'integer',
        'priority' => 'integer',
    ];

    public function skill(): BelongsTo { return $this->belongsTo(Skill::class, 'skill_id'); }
    public function job(): BelongsTo { return $this->belongsTo(JobPosting::class, 'job_posting_id'); }
}
