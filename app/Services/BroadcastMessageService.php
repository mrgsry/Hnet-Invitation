<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\InvitationGuest;

/**
 * Broadcast WA tanpa API pihak ketiga (docs/07 §5): placeholder diganti
 * server-side dengan data undangan ter-escape, keluaran link wa.me siap buka.
 */
class BroadcastMessageService
{
    /** Preset pesan bawaan (docs/07 §5) — Formal & Santai. */
    public const PRESETS = [
        'formal' => "Kepada Yth. Bapak/Ibu/Saudara/i {nama},\n\nAssalamu'alaikum warahmatullahi wabarakatuh.\nDengan penuh rasa syukur, keluarga {host} mengundang Bapak/Ibu/Saudara/i untuk menghadiri acara khitanan putra kami, {anak}, yang insya Allah akan diselenggarakan pada:\n\n📅 {tanggal}\n🕗 {waktu}\n📍 {lokasi}\n\nDetail acara dan konfirmasi kehadiran dapat dilihat melalui tautan berikut:\n{link}\n\nMerupakan suatu kehormatan dan kebahagiaan bagi kami sekeluarga apabila Bapak/Ibu/Saudara/i berkenan hadir untuk memberikan doa restu kepada {anak}.\n\nWassalamu'alaikum warahmatullahi wabarakatuh.\n\nKeluarga {host}",
        'santai' => "Halo {nama}! 👋\n\nAssalamu'alaikum… Kami dari keluarga {host} ingin mengundang kamu ke acara khitanan {anak}! 🎉\n\n🗓️ {tanggal}\n⏰ {waktu}\n📍 {lokasi}\n\nBuka linknya ya untuk detail lengkapnya & konfirmasi kehadiran:\n{link}\n\nDitunggu kehadirannya! Doa terbaik untuk {anak} juga ditunggu 😊\n\n— Keluarga {host}",
    ];

    public const PLACEHOLDERS = ['nama', 'anak', 'tanggal', 'waktu', 'lokasi', 'host', 'link'];

    /**
     * Susun isi pesan untuk satu tamu (atau tanpa tamu → sapaan umum).
     */
    public function render(Invitation $invitation, string $template, ?InvitationGuest $guest): string
    {
        $link = $guest
            ? route('invitation.guest', ['slug' => $invitation->slug, 'token' => $guest->token])
            : route('invitation.show', ['slug' => $invitation->slug]);

        $config = app(InvitationRenderer::class)->buildConfig($invitation);

        $replacements = [
            '{nama}' => $guest?->name ?? 'Bapak/Ibu/Saudara/i',
            '{anak}' => (string) ($config['child']['name'] ?? $invitation->child_name ?? ''),
            '{tanggal}' => (string) ($config['event']['dayLabel'] ?? ($invitation->event_date?->translatedFormat('l, d F Y') ?? '')),
            '{waktu}' => (string) ($config['event']['timeLabel'] ?? ''),
            '{lokasi}' => (string) ($config['event']['address'] ?? $invitation->address ?? ''),
            '{host}' => (string) ($config['sender']['host'] ?? $invitation->host_name ?? ''),
            '{link}' => $link,
        ];

        return strtr($template, $replacements);
    }

    /**
     * Link wa.me siap buka: nomor tamu bila ada (fallback kosong → pilih kontak).
     */
    public function waLink(Invitation $invitation, string $template, ?InvitationGuest $guest): string
    {
        $message = rawurlencode($this->render($invitation, $template, $guest));

        $wa = $guest !== null ? InvitationCompleteness::normalizeWa($guest->wa_number) : null;

        return $wa !== null
            ? "https://wa.me/{$wa}?text={$message}"
            : "https://wa.me/?text={$message}";
    }

    /**
     * Link umum (tanpa nama tamu) untuk tombol "Bagikan" kartu dashboard.
     */
    public function shareLink(Invitation $invitation, string $template): string
    {
        return $this->waLink($invitation, $template, null);
    }
}
