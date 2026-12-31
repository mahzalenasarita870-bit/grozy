<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'order_code',
        'firebase_doc_id',
        'user_id',
        'store_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'shipping_address',
        'shipping_latitude',
        'shipping_longitude',
        'courier_latitude',
        'courier_longitude',
        'courier_location_updated_at',
        'courier_code',
        'courier_service',
        'courier_etd',
        'tracking_number',
        'subtotal',
        'shipping_cost',
        'total_price',
        'payment_method',
        'payment_status',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'shipping_cost' => 'integer',
            'total_price' => 'integer',
            'shipping_latitude' => 'float',
            'shipping_longitude' => 'float',
            'courier_latitude' => 'float',
            'courier_longitude' => 'float',
            'courier_location_updated_at' => 'datetime',
        ];
    }

    public function distanceKm(?float $fromLat, ?float $fromLng, ?float $toLat, ?float $toLng): ?float
    {
        if ($fromLat === null || $fromLng === null || $toLat === null || $toLng === null) {
            return null;
        }
        $earthRadius = 6371.0;
        $dLat = deg2rad($toLat - $fromLat);
        $dLon = deg2rad($toLng - $fromLng);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($fromLat)) * cos(deg2rad($toLat)) * sin($dLon / 2) ** 2;
        return round($earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a)), 2);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }
}
