<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockCountItem extends Model
{
    public const RESULTS = ['found' => 'Found', 'missing' => 'Missing', 'damaged' => 'Damaged', 'transferred' => 'Transferred'];

    public static function expectedStatus(Asset $asset): string
    {
        $status = strtolower((string) $asset->status?->name);

        return match (true) {
            (bool) $asset->retired_at, (bool) $asset->sale_date,
            in_array($status, ['retired', 'disposal', 'disposed', 'sold'], true) => 'retired',
            in_array($status, ['service', 'in repair', 'service & repair', 'maintenance'], true) => 'maintenance',
            $asset->isCurrentlyCheckedOut(), (bool) $asset->assigned_to_user_id => 'checked_out',
            default => 'available',
        };
    }

    protected $fillable = [
        'stock_count_id',
        'asset_id',
        'expected_status',
        'found_status',
        'verified_by_user_id',
        'verified_at',
        'notes',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];

    public function stockCount(): BelongsTo
    {
        return $this->belongsTo(StockCount::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class)->withTrashed();
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }
}
