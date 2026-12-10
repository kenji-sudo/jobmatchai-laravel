<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table "students" of the C# schema (same name and columns). */
class Student extends Model
{
    use HasUuids;

    protected $table = 'students';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'gwa' => 'decimal:2',
        'graduation_date' => 'date',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function skills(): HasMany { return $this->hasMany(StudentSkill::class, 'student_id'); }
    public function certifications(): HasMany { return $this->hasMany(Certification::class, 'student_id'); }
    public function internships(): HasMany { return $this->hasMany(Internship::class, 'student_id'); }
    public function placements(): HasMany { return $this->hasMany(PlacementRecord::class, 'student_id'); }
    public function matchResults(): HasMany { return $this->hasMany(MatchResult::class, 'student_id'); }
}
