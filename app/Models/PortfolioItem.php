<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioItem extends Model
{
    protected $fillable = ['job_seeker_profile_id', 'title', 'project_type', 'description', 'url', 'year'];

    protected function casts(): array
    {
        return ['year' => 'integer'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(JobSeekerProfile::class, 'job_seeker_profile_id');
    }
}
