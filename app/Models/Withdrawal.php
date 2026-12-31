<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Withdrawal extends Model
{
    protected $fillable = [
        'withdrawal_code',
        'store_id',
        'user_id',
        'amount',
        'bank_name',
        'account_number',
        'account_holder',
        'status',
        'gateway',
        'gateway_reference',
        'gateway_url',
        'gateway_status',
        'gateway_response',
        'seller_note',
        'admin_note',
        'transfer_reference',
        'processed_by',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'gateway_response' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'paid' => 'Sudah Ditransfer',
            'approved' => 'Disetujui (Menunggu Transfer)',
            'rejected' => 'Ditolak (Saldo Dikembalikan)',
            default => 'Menunggu Verifikasi Admin',
        };
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'paid' => 'success',
            'approved' => 'info',
            'rejected' => 'danger',
            default => 'warning',
        };
    }
}
