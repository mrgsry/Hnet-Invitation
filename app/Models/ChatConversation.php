<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ChatConversation extends Model
{
    /**
     * Batas balasan auto-responder sebelum penawaran handoff ke admin
     * (docs/07 §2b): 3 giliran bolak-balik.
     */
    public const BOT_MAX_EXCHANGES = 3;

    protected $fillable = [
        'order_id',
        'user_id',
        'status',
        'bot_exchanges',
        'admin_id',
        'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
        ];
    }

    public function isBotPhase(): bool
    {
        return $this->status === 'bot';
    }

    public function botLimitReached(): bool
    {
        return $this->bot_exchanges >= self::BOT_MAX_EXCHANGES;
    }

    public function shouldOfferHandoff(): bool
    {
        return $this->isBotPhase() && $this->botLimitReached();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id')->orderBy('id');
    }

    public function lastMessage(): HasOne
    {
        return $this->hasOne(ChatMessage::class, 'conversation_id')->latestOfMany();
    }
}
