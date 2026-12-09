<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PpobDeposit extends Model
{
    protected $fillable = ['ppob_server_id', 'store_id', 'amount', 'notes', 'user_id'];

    public function server(): BelongsTo
    {
        return $this->belongsTo(PpobServer::class, 'ppob_server_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
