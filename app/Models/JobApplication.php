<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobApplication extends Model
{
    protected $fillable = [
        'job_seeker_profile_id', 'job_posting_id', 'resume_id', 'status', 'cover_note',
        'is_identity_unmasked', 'unmask_requested_at', 'unmask_approved_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'is_identity_unmasked' => 'boolean',
            'unmask_requested_at' => 'datetime',
            'unmask_approved_at' => 'datetime',
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(JobSeekerProfile::class, 'job_seeker_profile_id');
    }

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }

    public function isUnmaskPending(): bool
    {
        return $this->unmask_requested_at !== null && ! $this->is_identity_unmasked;
    }
}
