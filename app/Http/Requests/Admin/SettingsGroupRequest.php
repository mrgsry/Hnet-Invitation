<?php

namespace App\Http\Requests\Admin;

use App\Http\Controllers\Admin\SettingController;
use Illuminate\Foundation\Http\FormRequest;

class SettingsGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        $group = SettingController::GROUPS[$this->input('group')] ?? null;

        if ($group === null) {
            return ['group' => ['prohibited']];
        }

        // Aturan per key dari definisi grup — hanya key terdaftar yang lolos.
        return collect($group['fields'])
            ->mapWithKeys(fn (array $field): array => ["values.{$field['key']}" => $field['rules']])
            ->all();
    }
}
