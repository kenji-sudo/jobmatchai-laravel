<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Laravel support table "assistant_messages": Jay-Jay chat history per account (C# kept it in the session only). */
class AssistantMessage extends Model
{
    protected $table = 'assistant_messages';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['created_at' => 'datetime'];
}
