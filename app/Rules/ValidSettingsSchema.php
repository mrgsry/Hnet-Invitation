<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validasi struktur `settings_schema` template (docs/04 §3):
 * berupa JSON dengan `groups[]` (atau langsung list grup) yang tiap grupnya
 * punya `id`/`label` dan `fields[]` dengan `key` + `type`.
 */
class ValidSettingsSchema implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $schema = is_string($value) ? json_decode($value, true) : $value;

        if (is_null($schema) && is_string($value) && trim($value) !== '') {
            $fail('Kolom :attribute bukan JSON yang valid.');

            return;
        }

        if ($schema === null || $schema === [] || $schema === '') {
            return; // Kosong diperbolehkan — fallback schema bawaan tema.
        }

        if (! is_array($schema)) {
            $fail('Kolom :attribute harus berupa objek/list JSON.');

            return;
        }

        $groups = $schema['groups'] ?? (array_is_list($schema) ? $schema : null);

        if (! is_array($groups) || $groups === []) {
            $fail('Kolom :attribute wajib punya "groups" berisi minimal satu grup.');

            return;
        }

        foreach ($groups as $index => $group) {
            if (! is_array($group) || ! filled($group['id'] ?? null) || ! filled($group['label'] ?? null)) {
                $fail('Grup ke-'.($index + 1).' wajib punya "id" dan "label".');

                return;
            }

            $fields = $group['fields'] ?? null;

            if (! is_array($fields)) {
                $fail("Grup \"{$group['id']}\" wajib punya daftar \"fields\".");

                return;
            }

            foreach ($fields as $fieldIndex => $field) {
                if (! is_array($field) || ! filled($field['key'] ?? null) || ! filled($field['label'] ?? null) || ! filled($field['type'] ?? null)) {
                    $fail('Field ke-'.($fieldIndex + 1)." pada grup \"{$group['id']}\" wajib punya \"key\", \"label\", dan \"type\".");

                    return;
                }
            }
        }
    }
}
