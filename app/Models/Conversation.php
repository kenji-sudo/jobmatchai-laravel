<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Table "Conversations" of the C# schema (same name and columns). */
class Conversation extends Model
{
    use HasUuids;

    protected $table = 'Conversations';
    protected $primaryKey = 'Id';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = [
        'UpdatedAt' => 'datetime',
    ];

    public function messages(): HasMany { return $this->hasMany(InboxMessage::class, 'ConversationId')->orderBy('CreatedAt'); }
    public function application(): BelongsTo { return $this->belongsTo(RecruitmentApplication::class, 'ApplicationId'); }
    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'OwnerUserId'); }
}
