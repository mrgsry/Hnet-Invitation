<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Template extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'folder_path',
        'thumbnail_path',
        'description',
        'price',
        'discount_price',
        'settings_schema',
        'is_active',
        'is_featured',
        'is_free_trial',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'settings_schema' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'is_free_trial' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Pool slide sorotan publik (landing & katalog, docs/05 §2): template
     * unggulan lebih dulu, kekurangan slot diisi template aktif lain supaya
     * carousel tetap punya beberapa desain untuk dipilih pengunjung.
     */
    public static function spotlightPool(int $limit): Collection
    {
        $featured = static::query()
            ->with('category')
            ->where('is_active', true)
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->take($limit)
            ->get();

        if ($featured->count() >= $limit) {
            return $featured;
        }

        $fill = static::query()
            ->with('category')
            ->where('is_active', true)
            ->where('is_featured', false)
            ->whereNotIn('id', $featured->pluck('id'))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->take($limit - $featured->count())
            ->get();

        return $featured->concat($fill)->values();
    }

    /**
     * Folder tema: folder_path eksplisit menang; fallback slug (template lama).
     */
    public function themeFolder(): string
    {
        return $this->folder_path ?: $this->slug;
    }

    /**
     * URL thumbnail katalog: kolom thumbnail_path bila terisi,
     * fallback cover aset tema (rasio 3:4) — docs/05 §2.
     */
    public function thumbnailUrl(): string
    {
        if (filled($this->thumbnail_path)) {
            return preg_match('#^https?://#i', $this->thumbnail_path)
                ? $this->thumbnail_path
                : asset($this->thumbnail_path);
        }

        return asset('templates/'.$this->themeFolder().'/assets/img/cover-link.jpeg');
    }

    public function hasPromo(): bool
    {
        return ! $this->is_free_trial
            && filled($this->discount_price)
            && (float) $this->discount_price < (float) $this->price;
    }

    /**
     * Harga efektif (promo bila ada); trial → "Gratis".
     */
    public function priceLabel(): string
    {
        if ($this->is_free_trial) {
            return 'Gratis';
        }

        $amount = $this->hasPromo() ? $this->discount_price : $this->price;

        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }

    /**
     * Label harga normal tercoret (null bila tanpa promo/trial).
     */
    public function originalPriceLabel(): ?string
    {
        if (! $this->hasPromo()) {
            return null;
        }

        return 'Rp '.number_format((float) $this->price, 0, ',', '.');
    }

    /**
     * Daftar fitur untuk halaman detail — dari label grup settings_schema
     * + bagian extras (galeri/musik/latar) — docs/05 §3.
     * Mendukung schema bentuk list (seed G1) maupun {"groups": [...]} (docs/02 §9).
     */
    public function featureList(): array
    {
        $schema = $this->settings_schema ?? [];
        $groups = $schema['groups'] ?? (array_is_list($schema) ? $schema : []);

        $labels = collect($groups)
            ->pluck('label')
            ->filter(fn ($label) => is_string($label) && $label !== '');

        $extraLabels = [
            'galeri' => 'Galeri Foto + Lightbox',
            'musik' => 'Musik Latar',
            'backgrounds' => 'Pilih 2 Latar Bergambar',
        ];

        foreach (($schema['extras'] ?? []) as $extra) {
            $labels->push($extraLabels[$extra] ?? ucfirst((string) $extra));
        }

        return $labels->unique()->values()->all();
    }
}
