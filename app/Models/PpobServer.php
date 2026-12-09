<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PpobServer extends Model
{
    protected $fillable = ['name', 'is_active'];

    public function balances(): HasMany
    {
        return $this->hasMany(PpobServerBalance::class, 'ppob_server_id');
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(PpobDeposit::class, 'ppob_server_id');
    }
}
