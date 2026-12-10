<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Table "job_postings" of the C# schema (same name and columns). */
class JobPosting extends Model
{
    use HasUuids;

    protected $table = 'job_postings';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'posted_date' => 'datetime',
        'deadline' => 'datetime',
        'is_active' => 'boolean',
        'min_salary' => 'decimal:2',
        'max_salary' => 'decimal:2',
        'min_experience_years' => 'integer',
        'views' => 'integer',
        'applications' => 'integer',
    ];

    public const TYPES = ['FullTime' => 'Full-time', 'PartTime' => 'Part-time', 'Internship' => 'Internship / OJT', 'Contract' => 'Contract', 'Freelance' => 'Freelance'];
    public function employer(): BelongsTo { return $this->belongsTo(Employer::class, 'employer_id'); }
    public function jobSkills(): HasMany { return $this->hasMany(JobSkill::class, 'job_posting_id'); }
    public function approval(): HasOne { return $this->hasOne(JobApproval::class, 'JobId'); }
    public function typeLabel(): string { return self::TYPES[$this->employment_type] ?? (string) $this->employment_type; }
    /** Published = approved by staff, active, employer verified and not past its deadline. */
    public function scopePublished($query)
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('deadline')->orWhere('deadline', '>', now()))
            ->whereHas('approval', fn ($q) => $q->where('Approved', true))
            ->whereHas('employer.verification', fn ($q) => $q->where('Verified', true));
    }
}
