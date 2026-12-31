<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppNotification extends Model
{
    protected $table = 'notifications';

    protected $fillable = [
        'user_id',
        'target_role',
        'title',
        'body',
        'type',
        'data_json',
        'fcm_sent',
        'fcm_response',
        'is_read',
    ];

    protected function casts(): array
    {
        return [
            'data_json' => 'array',
            'fcm_sent' => 'boolean',
            'is_read' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
