<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Table "candidate_resumes" of the C# schema (same name and columns). */
class CandidateResume extends Model
{
    use HasUuids;

    protected $table = 'candidate_resumes';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'uploaded_at' => 'datetime',
    ];
}
