<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'category',
        'description',
        'address',
        'city',
        'province',
        'city_id',
        'latitude',
        'longitude',
        'phone',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'rating',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'rating' => 'float',
        ];
    }

    public function getImageUrlAttribute(): string
    {
        return match ($this->slug) {
            'fresh-fruit' => '/images/products/buah buahan.png',
            'istana-daging-segar' => '/images/products/toko daging.jpg',
            'istana-frozen-food' => '/images/products/fozen food.png',
            'zona-minuman' => '/images/products/toko minuman.jpg',
            'artisan-bakehouse' => '/images/products/toko roti.jpg',
            'lengkap-sembako' => '/images/products/lengkap sembako.png',
            'toko-bahan-dapur' => '/images/products/toko bahan dapur.jpg',
            'toko-sayur' => '/images/products/toko sayur.jpg',
            default => '/images/brand/logo.png',
        };
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function walletSummary(): array
    {
        $paidOrders = $this->orders()
            ->where('payment_status', 'paid')
            ->where('status', '!=', 'Ditolak');

        $totalSales = (int) (clone $paidOrders)->sum('subtotal');
        $completedSales = (int) (clone $paidOrders)->where('status', 'Selesai')->sum('subtotal');
        $inProgressSales = max(0, $totalSales - $completedSales);
        $totalShipping = (int) (clone $paidOrders)->sum('shipping_cost');
        $pendingPaymentSales = (int) $this->orders()
            ->where('payment_status', 'pending')
            ->where('status', '!=', 'Ditolak')
            ->sum('subtotal');

        $withdrawnPaid = (int) $this->withdrawals()->where('status', 'paid')->sum('amount');
        $withdrawnReserved = (int) $this->withdrawals()->whereIn('status', ['pending', 'approved'])->sum('amount');
        $availableBalance = max(0, $totalSales - $withdrawnPaid - $withdrawnReserved);

        return [
            'total_sales' => $totalSales,
            'completed_sales' => $completedSales,
            'in_progress_sales' => $inProgressSales,
            'total_shipping' => $totalShipping,
            'pending_payment_sales' => $pendingPaymentSales,
            'withdrawn_paid' => $withdrawnPaid,
            'withdrawn_reserved' => $withdrawnReserved,
            'available_balance' => $availableBalance,
        ];
    }
}
