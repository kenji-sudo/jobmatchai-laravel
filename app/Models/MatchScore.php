<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchScore extends Model
{
    protected $fillable = [
        'resume_id', 'job_posting_id', 'cosine_similarity', 'rf_match_score',
        'model_version', 'shap_feature_weights', 'missing_skills_summary',
    ];

    protected function casts(): array
    {
        return [
            'cosine_similarity' => 'float',
            'rf_match_score' => 'float',
            'shap_feature_weights' => 'array',
        ];
    }

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }
}
