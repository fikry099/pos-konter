<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionDetail extends Model
{
    public const ACCESSORY_BONUS_RATE = 1000;

    protected $fillable = [
        'transaction_id',
        'product_id',
        'custom_name',
        'served_by_user_id',
        'target_phone',
        'digital_provider',
        'qty',
        'cost_price',
        'selling_price',
        'subtotal',
        'profit',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'profit' => 'decimal:2',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function servedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'served_by_user_id');
    }

    public function scopeEligibleForEmployeeBonus(
        Builder $query,
        int|string|null $storeId,
        CarbonInterface $start,
        CarbonInterface $end,
    ): Builder {
        return $query
            ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
            ->where('transactions.status', 'completed')
            ->whereBetween('transactions.created_at', [$start, $end])
            ->when($storeId !== null, fn (Builder $query) => $query->where('transactions.store_id', $storeId))
            ->whereHas('servedBy', fn (Builder $query) => $query->where('role', 'karyawan'))
            ->whereHas('product.category', function (Builder $categoryQuery) {
                $categoryQuery->where(function (Builder $query) {
                    $query->where('slug', 'LIKE', '%aksesoris%')
                        ->orWhere('name', 'LIKE', '%Aksesoris%')
                        ->orWhereHas('parent', function (Builder $parentQuery) {
                            $parentQuery->where('slug', 'LIKE', '%aksesoris%')
                                ->orWhere('name', 'LIKE', '%Aksesoris%')
                                ->orWhereHas('parent', function (Builder $grandParentQuery) {
                                    $grandParentQuery->where('slug', 'LIKE', '%aksesoris%')
                                        ->orWhere('name', 'LIKE', '%Aksesoris%');
                                });
                        });
                });
            });
    }
}
