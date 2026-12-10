<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table "certifications" of the C# schema (same name and columns). */
class Certification extends Model
{
    use HasUuids;

    protected $table = 'certifications';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'date_issued' => 'datetime',
        'expiry_date' => 'datetime',
    ];

    public function student(): BelongsTo { return $this->belongsTo(Student::class, 'student_id'); }
}
