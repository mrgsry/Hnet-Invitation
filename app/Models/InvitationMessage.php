<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ucapan/doa tamu + status reservasi kehadiran pada undangan publik.
 * Disimpan sebagai teks polos — tema mencetaknya lewat auto-escape Blade.
 */
class InvitationMessage extends Model
{
    use HasFactory;

    /** Label status kehadiran untuk badge tamu (kunci enum `attendance`). */
    public const ATTENDANCE_LABELS = [
        'hadir' => 'Hadir',
        'tidak_hadir' => 'Tidak Hadir',
        'ragu' => 'Masih Ragu',
    ];

    protected $fillable = [
        'invitation_id',
        'guest_name',
        'attendance',
        'message',
        'is_approved',
        'ip_hash',
    ];

    protected function casts(): array
    {
        return [
            'is_approved' => 'boolean',
        ];
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function attendanceLabel(): ?string
    {
        return $this->attendance !== null
            ? (self::ATTENDANCE_LABELS[$this->attendance] ?? null)
            : null;
    }

    /**
     * Bentuk data untuk tema (`$config['messages']`) sekaligus respons JSON
     * setelah tamu mengirim ucapan — satu format, dipakai renderer & controller.
     *
     * @return array{id: int, name: string, attendance: ?string, attendanceLabel: ?string, message: ?string, time: ?string}
     */
    public function toGuestArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->guest_name,
            'attendance' => $this->attendance,
            'attendanceLabel' => $this->attendanceLabel(),
            'message' => $this->message,
            'time' => $this->created_at?->translatedFormat('d M Y H:i'),
        ];
    }
}
