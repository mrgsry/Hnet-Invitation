<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvitationGuest extends Model
{
    use HasFactory;

    protected $fillable = ['invitation_id', 'name', 'wa_number', 'token', 'view_count', 'is_sent', 'sent_at'];

    protected function casts(): array
    {
        return [
            'view_count' => 'integer',
            'is_sent' => 'boolean',
            'sent_at' => 'datetime',
        ];
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }
}
