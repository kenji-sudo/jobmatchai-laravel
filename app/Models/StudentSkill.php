<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table "student_skills" of the C# schema (same name and columns). */
class StudentSkill extends Model
{
    use HasUuids;

    protected $table = 'student_skills';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'proficiency_level' => 'integer',
        'years_of_experience' => 'integer',
    ];

    public function skill(): BelongsTo { return $this->belongsTo(Skill::class, 'skill_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class, 'student_id'); }
}
