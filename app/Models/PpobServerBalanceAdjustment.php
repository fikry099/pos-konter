<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PpobServerBalanceAdjustment extends Model
{
    protected $fillable = [
        'store_id',
        'ppob_server_id',
        'user_id',
        'previous_balance',
        'new_balance',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'previous_balance' => 'decimal:2',
            'new_balance' => 'decimal:2',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(PpobServer::class, 'ppob_server_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
