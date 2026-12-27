<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form pemesanan undangan (docs/07 §2): mode layanan, judul internal, catatan.
 * Nominal unik digenerate server saat order dibuat.
 */
class OrderStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'setup_mode' => ['required', Rule::in(['self_service', 'assisted'])],
            'title' => ['required', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul undangan wajib diisi (hanya untuk memudahkan Anda membedakan, tidak tampil ke tamu).',
        ];
    }
}
