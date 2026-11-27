<?php

namespace App\Models;

use App\Enums\ChatRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = [
        'chat_session_id',
        'role',
        'content',
        'sources',
    ];

    protected function casts(): array
    {
        return [
            'role' => ChatRole::class,
            // array of {document_id, title, page}
            'sources' => 'array',
        ];
    }

    public function isAssistant(): bool
    {
        return $this->role === ChatRole::Assistant;
    }

    public function chatSession(): BelongsTo
    {
        return $this->belongsTo(ChatSession::class);
    }
}
