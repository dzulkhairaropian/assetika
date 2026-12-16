<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockCount extends Model
{
    public const STATUSES = ['draft' => 'Draft', 'in_progress' => 'In Progress', 'completed' => 'Completed'];

    protected $fillable = [
        'name',
        'location_id',
        'created_by_user_id',
        'status',
        'start_date',
        'end_date',
        'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public static function progressCounts(): array
    {
        return [
            'items',
            'items as verified_count' => fn ($query) => $query->whereNotNull('found_status'),
            'items as flagged_count' => fn ($query) => $query->where('found_status', '!=', 'found'),
        ];
    }

    public function eligibleAssets(): Builder
    {
        return Asset::query()
            ->when($this->location_id, fn ($query, $location) => $query->where('location_id', $location))
            ->whereNotIn('assets.id', $this->items()->select('asset_id'));
    }

    public function isComplete(): bool
    {
        return $this->status === 'completed';
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockCountItem::class);
    }
}
