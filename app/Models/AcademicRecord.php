<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Table "academic_records" of the C# schema (same name and columns). */
class AcademicRecord extends Model
{
    use HasUuids;

    protected $table = 'academic_records';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'graduation_date' => 'date',
        'gwa' => 'decimal:2',
        'graduated' => 'boolean',
        'uploaded_at' => 'datetime',
    ];
}
