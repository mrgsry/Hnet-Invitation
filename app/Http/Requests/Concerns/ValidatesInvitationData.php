<?php

namespace App\Http\Requests\Concerns;

/**
 * Aturan payload editor data undangan (grup dari settings_schema tema):
 * fields[key] (teks), features[subkey] (switch), agenda[] (repeatable).
 * Dipakai bersama editor admin & customer (docs/03 §3) — server = sumber kebenaran.
 */
trait ValidatesInvitationData
{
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
