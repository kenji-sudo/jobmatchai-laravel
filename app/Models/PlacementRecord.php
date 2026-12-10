<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Table "placement_records" of the C# schema (same name and columns). */
class PlacementRecord extends Model
{
    use HasUuids;

    protected $table = 'placement_records';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'placement_date' => 'datetime',
    ];

    public const STATUSES = ['Pending', 'Hired', 'Rejected', 'OfferAccepted', 'OfferDeclined', 'Internship'];
    public function job(): BelongsTo { return $this->belongsTo(JobPosting::class, 'job_posting_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class, 'student_id'); }
}
