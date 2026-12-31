<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cart extends Model
{
    protected $fillable = [
        'user_id',
        'product_id',
        'qty',
        'is_selected',
    ];

    protected $appends = ['subtotal'];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'is_selected' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getSubtotalAttribute(): int
    {
        if (! $this->relationLoaded('product') || ! $this->product) {
            return 0;
        }
        return (int) $this->product->price * (int) $this->qty;
    }
}
