<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Resume extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_seeker_profile_id', 'original_filename', 'storage_path', 'mime_type', 'file_size',
        'extracted_text', 'anonymized_text', 'is_primary', 'embedding', 'embedding_model', 'processing_error',
    ];

    protected $hidden = ['embedding'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean', 'embedding' => 'array'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(JobSeekerProfile::class, 'job_seeker_profile_id');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'resume_skills', 'resume_id', 'skill_id')
            ->withPivot(['proficiency_level', 'source_section'])->withTimestamps();
    }

    public function matchScores(): HasMany
    {
        return $this->hasMany(MatchScore::class);
    }
}
