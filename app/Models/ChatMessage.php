<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = [
        'conversation_id',
        'sender_role',
        'user_id',
        'body',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'conversation_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Nama tampilan pengirim — pesan bot tidak punya user.
     */
    public function authorName(): string
    {
        return match ($this->sender_role) {
            'bot' => 'Asisten',
            'admin' => $this->author?->name ?? 'Admin',
            default => $this->author?->name ?? 'Customer',
        };
    }
}
