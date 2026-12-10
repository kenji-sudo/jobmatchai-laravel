<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table "RecruitmentApplications" of the C# schema (same name and columns). */
class RecruitmentApplication extends Model
{
    use HasUuids;

    protected $table = 'RecruitmentApplications';
    protected $primaryKey = 'Id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'CreatedAt' => 'datetime',
        'UpdatedAt' => 'datetime',
    ];

    public function job(): BelongsTo { return $this->belongsTo(JobPosting::class, 'JobId'); }
    public function candidate(): BelongsTo { return $this->belongsTo(User::class, 'CandidateUserId'); }
}
