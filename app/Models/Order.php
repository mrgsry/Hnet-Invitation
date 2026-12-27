<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'order_code',
        'user_id',
        'template_id',
        'setup_mode',
        'status',
        'amount',
        'assisted_fee',
        'work_status',
        'verified_by',
        'verified_at',
        'expires_at',
        'notes',
        'payment_proof',
        'unique_amount',
        'admin_note',
        'paid_at',
        'review_reminded_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'assisted_fee' => 'decimal:2',
            'unique_amount' => 'decimal:2',
            'verified_at' => 'datetime',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'review_reminded_at' => 'datetime',
        ];
    }

    /**
     * Status dibayar: order aktif atau menunggu review customer (assisted) —
     * dipakai statistik pendapatan dan tab "Dibayar" (docs/04 §1, §5).
     */
    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    /**
     * Pembayaran tuntas: sudah diverifikasi admin, atau tanpa tagihan
     * (trial gratis) — dipakai gate publikasi (docs/07 §4).
     */
    public function isPaymentSettled(): bool
    {
        return $this->isPaid() || (float) $this->amount === 0.0;
    }

    /**
     * Label badge work_status untuk antrean pengerjaan.
     */
    public function workStatusBadge(): string
    {
        return match ($this->work_status) {
            'in_progress' => 'in_progress',
            'done' => $this->status === 'review' ? 'review' : 'done',
            default => 'todo',
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function template(): BelongsTo
    {
        // Soft delete template tidak boleh memutus histori order (docs/08).
        return $this->belongsTo(Template::class)->withTrashed();
    }

    public function brief(): HasOne
    {
        return $this->hasOne(OrderBrief::class);
    }

    public function invitation(): HasOne
    {
        return $this->hasOne(Invitation::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
