<?php

namespace App\Models;

use App\Enums\EmploymentType;
use App\Enums\PostingStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobPosting extends Model
{
    use HasFactory;

    protected $fillable = [
        'employer_id', 'posted_by', 'title', 'description', 'employment_type',
        'min_experience_years', 'salary_benefits', 'location', 'target_programs', 'deadline',
        'status', 'embedding', 'embedding_model',
    ];

    protected $hidden = ['embedding'];

    protected function casts(): array
    {
        return [
            'employment_type' => EmploymentType::class,
            'status' => PostingStatus::class,
            'target_programs' => 'array',
            'embedding' => 'array',
            'deadline' => 'date',
            'min_experience_years' => 'float',
        ];
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employer_id');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'job_skills', 'job_posting_id', 'skill_id')
            ->withPivot(['is_required', 'priority_weight'])->withTimestamps();
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    /** Approved, not past deadline, employer account active. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', PostingStatus::Approved)
            ->where(fn ($q) => $q->whereNull('deadline')->orWhereDate('deadline', '>=', today()))
            ->whereHas('employer', fn ($q) => $q->where('is_active', true));
    }

    public function isOpen(): bool
    {
        return $this->status === PostingStatus::Approved
            && ($this->deadline === null || $this->deadline->endOfDay()->isFuture());
    }

    /** Text used for skill extraction and embeddings. */
    public function matchingText(): string
    {
        return trim($this->title."\n".$this->description."\n".implode(', ', $this->target_programs ?? []));
    }
}
