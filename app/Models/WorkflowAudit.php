<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Table "WorkflowAudits" of the C# schema (same name and columns). */
class WorkflowAudit extends Model
{
    use HasUuids;

    protected $table = 'WorkflowAudits';
    protected $primaryKey = 'Id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'CreatedAt' => 'datetime',
    ];

    /** Records who did what. The C# system writes the same rows. */
    public static function record(string $actorId, string $action, string $target): void
    {
        static::create(['ActorUserId' => $actorId, 'Action' => $action, 'Target' => $target, 'CreatedAt' => now()]);
    }
}
