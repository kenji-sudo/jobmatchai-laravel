<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Table "employers" of the C# schema (same name and columns). */
class Employer extends Model
{
    use HasUuids;

    protected $table = 'employers';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [

    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function jobs(): HasMany { return $this->hasMany(JobPosting::class, 'employer_id'); }
    public function verification(): HasOne { return $this->hasOne(EmployerVerification::class, 'EmployerId'); }
    public function isVerified(): bool { return (bool) $this->verification?->Verified; }
}
