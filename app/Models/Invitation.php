<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invitation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'template_id',
        'order_id',
        'slug',
        'title',
        'data',
        'child_name',
        'child_nickname',
        'event_date',
        'address',
        'quote',
        'agenda',
        'features',
        'gallery',
        'backgrounds',
        'music_path',
        'wa_number',
        'host_name',
        'share_message',
        'is_portfolio',
        'status',
        'published_at',
        'expires_at',
        'view_count',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'datetime',
            'data' => 'array',
            'agenda' => 'array',
            'features' => 'array',
            'gallery' => 'array',
            'backgrounds' => 'array',
            'is_portfolio' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'view_count' => 'integer',
        ];
    }

    /**
     * URL undangan publik memakai slug, bukan id.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function template(): BelongsTo
    {
        // Soft delete template tidak boleh memutus render undangan lama (docs/08).
        return $this->belongsTo(Template::class)->withTrashed();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function guests(): HasMany
    {
        return $this->hasMany(InvitationGuest::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(GalleryPhoto::class);
    }

    /**
     * Buku tamu (ucapan + reservasi kehadiran) — fitur `komentar`/`reservasi`.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(InvitationMessage::class);
    }
}
