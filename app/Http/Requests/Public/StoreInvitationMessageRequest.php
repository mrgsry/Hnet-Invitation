<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Buku tamu undangan publik: nama + kehadiran (reservasi) dan/atau ucapan.
 * Minimal salah satu: kehadiran atau ucapan. Honeypot `website` wajib kosong —
 * bot yang mengisinya ditolak validasi sebelum menyentuh database.
 */
class StoreInvitationMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $clean = fn (mixed $value): string => trim((string) preg_replace(
            '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u',
            '',
            (string) $value
        ));

        $this->merge([
            'guest_name' => $clean($this->input('guest_name')),
            'message' => $clean($this->input('message')),
        ]);
    }

    public function rules(): array
    {
        return [
            'guest_name' => ['required', 'string', 'max:80'],
            'attendance' => ['nullable', 'string', 'in:hadir,tidak_hadir,ragu'],
            'message' => ['required_without:attendance', 'nullable', 'string', 'max:1000'],
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'guest_name.required' => 'Nama wajib diisi.',
            'guest_name.max' => 'Nama maksimal 80 karakter.',
            'attendance.in' => 'Pilihan kehadiran tidak dikenali.',
            'message.required_without' => 'Tulis ucapan atau pilih kehadiran Anda.',
            'message.max' => 'Ucapan maksimal 1000 karakter.',
            'website.prohibited' => 'Permintaan ditolak.',
        ];
    }
}
