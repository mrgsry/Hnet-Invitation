<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Payload editor data undangan (grup dari settings_schema tema).
 * Struktur: fields[key] (teks), features[subkey] (switch), agenda[] (repeatable).
 * Dipakai admin undangan show & halaman pengerjaan — validasi identik
 * dengan editor customer (Fase 5).
 */
class InvitationDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'fields' => ['nullable', 'array'],
            'fields.*' => ['nullable', 'string', 'max:5000'],
            'features' => ['nullable', 'array', 'max:7'],
            'features.*' => ['boolean'],
            'agenda' => ['nullable', 'array', 'max:20'],
            'agenda.*.time' => ['nullable', 'string', 'max:40'],
            'agenda.*.title' => ['nullable', 'string', 'max:100'],
        ];
    }
}
