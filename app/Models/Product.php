<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $fillable = [
        'store_id',
        'category_id',
        'sku',
        'name',
        'category',
        'unit',
        'price',
        'weight_gram',
        'stock',
        'sold_count',
        'description',
        'image_url',
        'rating',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'weight_gram' => 'integer',
            'stock' => 'integer',
            'sold_count' => 'integer',
            'rating' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function getImageUrlAttribute(?string $value): string
    {
        if ($value && trim($value) !== '') {
            return $value;
        }
        return match ($this->sku) {
            'FR-001' => '/images/products/semangka.png',
            'FR-002' => '/images/products/alpukat.png',
            'FR-003' => '/images/products/naga.png',
            'FR-004' => '/images/products/melon.png',
            'FR-005' => '/images/products/strobery.png',
            'DG-001' => '/images/products/daging sapi.png',
            'DG-002' => '/images/products/wagyu.png',
            'DG-003' => '/images/products/ayam utuh.png',
            'FZ-001' => '/images/products/salmon.png',
            'FZ-002' => '/images/products/udang.png',
            'FZ-003' => '/images/products/kerang campur.png',
            'MN-001' => '/images/products/aquaviva.png',
            'MN-002' => '/images/products/cimory.png',
            'MN-003' => '/images/products/nescafe.png',
            'RT-001' => '/images/products/roti keju.png',
            'RT-002' => '/images/products/roti kupas.png',
            'SB-001' => '/images/products/beras.png',
            'SB-002' => '/images/products/minyak.png',
            'SB-003' => '/images/products/indomie.png',
            'DP-001' => '/images/products/racik.png',
            'DP-002' => '/images/products/santan.png',
            'SY-001' => '/images/products/bawang merah.png',
            'SY-002' => '/images/products/cabe merah.png',
            default => '/images/brand/logo.png',
        };
    }

    public function categoryRef(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }
}
