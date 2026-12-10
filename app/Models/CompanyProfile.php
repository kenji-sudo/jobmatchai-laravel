<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyProfile extends Model
{
    protected $fillable = ['user_id', 'industry', 'description', 'address', 'website', 'contact_person', 'contact_number', 'managed_by_career_center'];

    protected function casts(): array
    {
        return ['managed_by_career_center' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
