<?php

namespace App\Services;

use App\Models\Order;

/**
 * Auto-responder template (docs/07 §2b): jawaban berbasis keyword +
 * konteks pesanan — murni template PHP, tanpa layanan eksternal.
 */
class ChatBotResponder
{
    public function replyFor(Order $order, string $message): string
    {
        $text = mb_strtolower(trim($message));

        if (preg_match('/harga|bayar|tagih|transfer|nominal|biaya|rekening|rek\b/', $text)) {
            return $this->paymentReply($order);
        }

        if (preg_match('/status|progres|progress|kerjakan|kapan|selesai/', $text)) {
            return $this->progressReply($order);
        }

        if (preg_match('/revisi|ubah|ganti|edit|isi data|salah tulis/', $text)) {
            return $this->revisionReply($order);
        }

        if (preg_match('/batal|cancel|refund|kembalikan/', $text)) {
            return $this->cancellationReply();
        }

        return $this->fallbackReply();
    }

    public function handoffOffer(): string
    {
        return 'Sepertinya pertanyaan Anda lebih tepat dijawab langsung oleh tim kami. '
            .'Silakan klik tombol "Chat langsung dengan Admin" di bawah — Anda akan terhubung dengan admin tanpa perlu mengetik ulang.';
    }

    public function handoffAck(): string
    {
        return 'Baik, kami hubungkan dengan admin sekarang. Mohon tunggu sebentar — percakapan dan detail pesanan Anda sudah kami terima. 🙏';
    }

    private function paymentReply(Order $order): string
    {
        if ($order->isPaid()) {
            return sprintf(
                'Pembayaran pesanan #%s sudah kami terima — undangan bisa Anda isi di editor dan publikasikan kapan saja.',
                $order->order_code
            );
        }

        $amount = $order->status === 'pending' && filled($order->unique_amount)
            ? 'Rp '.number_format((float) $order->unique_amount, 0, ',', '.')
            : 'Rp '.number_format((float) $order->amount + (float) $order->assisted_fee, 0, ',', '.');

        $deadline = $order->expires_at
            ? ' Batas transfer: '.$order->expires_at->translatedFormat('d F Y H:i').'.'
            : '';

        return sprintf(
            'Untuk pesanan #%s, transfer TEPAT sebesar %s (sudah termasuk kode unik untuk pencocokan mutasi).%s '
            .'Setelah transfer, unggah bukti di halaman pesanan ya — verifikasi maksimal 1×24 jam.',
            $order->order_code,
            $amount,
            $deadline
        );
    }

    private function progressReply(Order $order): string
    {
        $status = match ($order->status) {
            'pending' => 'menunggu pembayaran Anda',
            'waiting_verification' => 'menunggu verifikasi bukti transfer (maksimal 1×24 jam)',
            'in_progress', 'review' => $order->work_status === 'in_progress'
                ? 'sedang dikerjakan tim kami'
                : 'aktif — undangan bisa Anda isi di editor',
            'active' => 'aktif — silakan isi editor lalu publikasikan',
            'cancelled' => 'ditolak admin (cek catatan di halaman pesanan)',
            'expired' => 'kadaluarsa — silakan buat pesanan baru dari katalog',
            default => 'sedang diproses',
        };

        return sprintf(
            'Pesanan #%s saat ini %s. Tulis saja di sini kalau ada yang ingin ditanyakan soal prosesnya.',
            $order->order_code,
            $status
        );
    }

    private function revisionReply(Order $order): string
    {
        if ($order->setup_mode === 'self_service') {
            return sprintf(
                'Pesanan #%s jalur "Kerjakan Sendiri" — semua data (nama anak, orang tua, acara, susunan acara, galeri) bisa Anda ubah sendiri di editor kapan saja, sebelum maupun sesudah publish.',
                $order->order_code
            );
        }

        return sprintf(
            'Untuk pesanan #%s jalur "Dibantu Tim", perubahan data dikomunikasikan lewat tim pengerjaan — catatan di halaman Brief Anda akan dibaca penuh oleh tim.',
            $order->order_code
        );
    }

    private function cancellationReply(): string
    {
        return 'Permintaan pembatalan perlu konfirmasi langsung admin agar aman. Silakan klik "Chat langsung dengan Admin" setelahnya, atau hubungi kami via WhatsApp.';
    }

    private function fallbackReply(): string
    {
        return 'Terima kasih sudah menulis! Tulis pertanyaan lebih spesifik — misalnya soal pembayaran, status pengerjaan, atau perubahan data — agar saya bisa membantu lebih tepat.';
    }
}
