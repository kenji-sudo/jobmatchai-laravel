<?php

namespace App\Models;

use App\Enums\SeekerType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JobSeekerProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'seeker_type', 'full_name', 'phone_number', 'home_address',
        'academic_program', 'graduation_year', 'years_of_experience', 'qualifications_summary',
    ];

    protected function casts(): array
    {
        return [
            'seeker_type' => SeekerType::class,
            'graduation_year' => 'integer',
            'years_of_experience' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resumes(): HasMany
    {
        return $this->hasMany(Resume::class);
    }

    public function primaryResume(): HasOne
    {
        return $this->hasOne(Resume::class)->where('is_primary', true);
    }

    public function portfolioItems(): HasMany
    {
        return $this->hasMany(PortfolioItem::class)->orderByDesc('year')->latest();
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    /** Anonymous label shown to employers before unmasking. */
    public function anonymousCode(): string
    {
        return 'Candidate #'.strtoupper(substr(hash('sha256', 'jm-'.$this->id.config('app.key')), 0, 6));
    }
}
