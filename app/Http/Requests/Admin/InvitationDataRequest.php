<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\ValidatesInvitationData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Payload editor data undangan (grup dari settings_schema tema).
 * Struktur: fields[key] (teks), features[subkey] (switch), agenda[] (repeatable).
 * Dipakai admin undangan show & halaman pengerjaan — validasi identik
 * dengan editor customer (Fase 5).
 */
class InvitationDataRequest extends FormRequest
{
    use ValidatesInvitationData;

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }
}
