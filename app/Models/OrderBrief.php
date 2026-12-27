<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderBrief extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'child_name',
        'child_nickname',
        'father_name',
        'mother_name',
        'event_date',
        'event_time_label',
        'address',
        'maps_url',
        'address_detail',
        'dress_code',
        'quote',
        'agenda',
        'features',
        'gallery',
        'backgrounds',
        'music_path',
        'wa_number',
        'host_name',
        'share_message',
        'style_notes',
        'photo_note',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'datetime',
            'agenda' => 'array',
            'features' => 'array',
            'gallery' => 'array',
            'backgrounds' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
