<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Formulir brief jalur "Dibantu Tim" (docs/07 §2) — kolom flat order_briefs,
 * bisa disimpan bertahap; terkunci saat admin memulai pengerjaan.
 */
class BriefRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'child_name' => ['required', 'string', 'max:100'],
            'child_nickname' => ['nullable', 'string', 'max:40'],
            'father_name' => ['nullable', 'string', 'max:100'],
            'mother_name' => ['nullable', 'string', 'max:100'],
            'event_date' => ['nullable', 'date'],
            'event_time_label' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:300'],
            'address_detail' => ['nullable', 'string', 'max:200'],
            'maps_url' => ['nullable', 'url', 'max:500'],
            'dress_code' => ['nullable', 'string', 'max:100'],
            'quote' => ['nullable', 'string', 'max:2000'],
            'agenda' => ['nullable', 'array', 'max:20'],
            'agenda.*.time' => ['nullable', 'string', 'max:40'],
            'agenda.*.title' => ['nullable', 'string', 'max:100'],
            'wa_number' => ['nullable', 'string', 'max:20'],
            'host_name' => ['nullable', 'string', 'max:120'],
            'share_message' => ['nullable', 'string', 'max:500'],
            'style_notes' => ['nullable', 'string', 'max:2000'],
            'photo_note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'child_name.required' => 'Nama anak wajib diisi — ini inti undangan.',
            'maps_url.url' => 'Link Google Maps tidak valid (mulai dengan http:// atau https://).',
        ];
    }
}
