<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Consumable extends Model
{
    use LogsActivity, SoftDeletes;

    protected $table = 'consumables';

    protected $fillable = [
        'product_id',
        'status_id',
        'notes',
        'quantity',
        'low_threshold',
        'purchase_cost',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'low_threshold' => 'integer',
        'purchase_cost' => 'decimal:2',
    ];

    public function scopeInventoryFilters($query, array $filters)
    {
        if (filled($filters['search'] ?? null)) {
            $like = '%'.$filters['search'].'%';
            $query->whereHas('product', fn ($product) => $product->where('name', 'like', $like)
                ->orWhere('product_type', 'like', $like)
                ->orWhereHas('brand', fn ($brand) => $brand->where('name', 'like', $like)));
        }

        foreach (['category_id', 'brand_id', 'product_id'] as $field) {
            $value = $filters[$field] ?? null;
            if (filled($value)) {
                $ids = is_array($value) ? $value : explode(',', $value);
                if ($field === 'product_id') {
                    $query->whereIn($field, $ids);
                } else {
                    $query->whereHas('product', fn ($product) => $product->whereIn($field, $ids));
                }
            }
        }

        return $query;
    }

    public function scopeStockLevel($query, ?string $level)
    {
        return match ($level) {
            'in_stock' => $query->whereColumn('quantity', '>', 'low_threshold'),
            'low_stock' => $query->whereColumn('quantity', '<=', 'low_threshold')->where('quantity', '>', 0),
            'out_of_stock' => $query->where('quantity', '<=', 0),
            default => $query,
        };
    }

    // Relationships
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    public function transactions()
    {
        return $this->hasMany(ConsumableTransaction::class)->orderBy('transaction_date', 'desc');
    }

    protected static function booted()
    {
        // saving fires for both create and update — no need for creating/updating hooks
        static::saving(function (self $model) {
            $statusId = $model->determineStatusId();
            if ($statusId !== null) {
                $model->status_id = $statusId;
            }
        });
    }

    private function determineStatusId(): ?int
    {
        $quantity = (int) ($this->quantity ?? 0);
        $threshold = (int) ($this->low_threshold ?? 0);

        $statusName = $quantity <= 0
            ? 'Out of Stock'
            : ($quantity <= $threshold ? 'Low Stock' : 'In Stock');

        $product = $this->relationLoaded('product') ? $this->product : $this->load('product')->product;
        if (! $product || ! $product->master_category_id) {
            $status = Status::where('name', $statusName)->whereNull('master_category_id')->first();
            if ($status) {
                return $status->id;
            }

            $status = Status::where('name', $statusName)->first();

            return $status?->id;
        }

        $status = Status::where('name', $statusName)
            ->where('master_category_id', $product->master_category_id)
            ->first();

        if (! $status) {
            $status = Status::where('name', $statusName)->whereNull('master_category_id')->first();
        }

        return $status?->id;
    }

    /**
     * Get the status badge color
     */
    public function getStatusColorAttribute(): string
    {
        return $this->status?->color ?? 'primary';
    }

    /**
     * Get the status badge icon
     */
    public function getStatusIconAttribute(): string
    {
        return $this->status?->icon ?? 'info';
    }

    /**
     * Check if consumable is low on stock
     */
    public function isLowStock(): bool
    {
        return $this->quantity <= $this->low_threshold && $this->quantity > 0;
    }

    /**
     * Check if consumable is out of stock
     */
    public function isOutOfStock(): bool
    {
        return $this->quantity <= 0;
    }

    /**
     * Check if consumable is in stock
     */
    public function isInStock(): bool
    {
        return $this->quantity > $this->low_threshold;
    }
}
