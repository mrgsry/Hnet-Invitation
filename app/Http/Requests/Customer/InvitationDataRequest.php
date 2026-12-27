<?php

namespace App\Http\Requests\Customer;

use App\Http\Requests\Concerns\ValidatesInvitationData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Editor undangan customer — validasi identik editor admin (trait bersama);
 * authorize hanya pemilik undangan.
 */
class InvitationDataRequest extends FormRequest
{
    use ValidatesInvitationData;

    public function authorize(): bool
    {
        // Pemilik divalidasi 404 di controller (bukan 403) agar keberadaan
        // undangan tidak bocor — konsisten dengan docs/02 §11.
        return (bool) $this->user();
    }
}
