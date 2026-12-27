<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class CategoryFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function prepareForValidation(): void
    {
        // Slug otomatis dari nama bila kosong (docs/04 §2).
        $this->merge([
            'slug' => Str::slug($this->input('slug') ?: $this->input('name', '')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $unique = 'unique:categories,slug';

        if ($category = $this->route('category')) {
            $unique .= ','.$category->id;
        }

        return [
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', 'max:80', $unique, 'regex:/^[a-z0-9-]+$/'],
            'icon' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:32767'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.unique' => 'Slug kategori sudah dipakai.',
            'slug.regex' => 'Slug hanya boleh huruf kecil, angka, dan tanda hubung.',
        ];
    }
}
