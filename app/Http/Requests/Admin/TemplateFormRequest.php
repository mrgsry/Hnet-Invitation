<?php

namespace App\Http\Requests\Admin;

use App\Rules\ValidSettingsSchema;
use App\Services\ThemeLocator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class TemplateFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function prepareForValidation(): void
    {
        $this->merge([
            // Slug otomatis dari nama; format kecil-tanda-hubung (docs/04 §3).
            'slug' => Str::slug($this->input('slug') ?: $this->input('name', '')),
            'is_active' => $this->boolean('is_active'),
            'is_featured' => $this->boolean('is_featured'),
            'is_free_trial' => $this->boolean('is_free_trial'),
        ]);
    }

    public function rules(): array
    {
        $themes = ThemeLocator::themes();
        $unique = 'unique:templates,slug';

        if ($template = $this->route('template')) {
            $unique .= ','.$template->id;
        }

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', $unique, 'regex:/^[a-z0-9-]+$/'],
            'folder_path' => ['required', 'string', 'max:120', 'in:'.implode(',', $themes)],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'discount_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99', 'lt:price'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'settings_schema' => ['nullable', 'json', new ValidSettingsSchema],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'is_free_trial' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:32767'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.unique' => 'Slug template sudah dipakai.',
            'slug.regex' => 'Slug hanya boleh huruf kecil, angka, dan tanda hubung.',
            'folder_path.in' => 'Folder tema tidak ditemukan di resources/views/templates.',
            'thumbnail.mimes' => 'Thumbnail wajib berformat JPG, PNG, atau WebP.',
            'thumbnail.max' => 'Ukuran thumbnail maksimal 1 MB.',
            'discount_price.lt' => 'Harga promo harus lebih kecil dari harga normal.',
        ];
    }
}
