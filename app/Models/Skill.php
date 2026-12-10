<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Table "skills" of the C# schema (same name and columns). */
class Skill extends Model
{
    use HasUuids;

    protected $table = 'skills';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [

    ];

    public const CATEGORIES = ['Technical', 'Soft', 'Language', 'Tool'];
}
