<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Table "company_follows" of the C# schema (same name and columns). */
class CompanyFollow extends Model
{
    protected $table = 'company_follows';
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'CreatedAt' => 'datetime',
    ];
}
