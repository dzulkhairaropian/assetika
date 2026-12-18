<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ConsumableTransaction extends Model
{
    protected $table = 'consumable_transactions';

    protected $fillable = [
        'consumable_id',
        'user_id',
        'checked_out_to_user_id',
        'type',
        'quantity',
        'quantity_before',
        'quantity_after',
        'unit_cost',
        'total_cost',
        'evidence_file_path',
        'notes',
        'transaction_date',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'quantity_before' => 'integer',
        'quantity_after' => 'integer',
        'unit_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'transaction_date' => 'datetime',
    ];

    public function scopeHistoryFilters($query, array $filters)
    {
        $from = $filters['start_date'] ?? $filters['from_date'] ?? $filters['created_from'] ?? null;
        $to = $filters['end_date'] ?? $filters['to_date'] ?? $filters['created_to'] ?? null;
        if ($from) {
            $query->whereDate('transaction_date', '>=', $from);
        }
        if ($to) {
            $query->whereDate('transaction_date', '<=', $to);
        }
        if (filled($filters['consumable_id'] ?? null)) {
            $query->where('consumable_id', $filters['consumable_id']);
        }
        if (filled($filters['search'] ?? null)) {
            $like = '%'.$filters['search'].'%';
            $query->where(fn ($q) => $q
                ->whereHas('consumable.product', fn ($product) => $product->where('name', 'like', $like)->orWhere('product_type', 'like', $like))
                ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $like))
                ->orWhereHas('checkedOutToUser', fn ($user) => $user->where('name', 'like', $like)));
        }

        return $query;
    }

    public function scopeHistoryTab($query, ?string $tab)
    {
        return match ($tab) {
            'restock', 'checkout' => $query->where('type', $tab),
            'today' => $query->whereDate('transaction_date', today()),
            default => $query,
        };
    }

    public function scopeHistoryOrder($query, array $filters)
    {
        $column = $filters['sort_by'] ?? null;
        if (! in_array($column, ['transaction_date', 'quantity_after', 'total_cost'], true)) {
            return $query->latest('transaction_date')->orderByDesc('id');
        }

        $direction = ($filters['sort_dir'] ?? 'asc') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($column, $direction)->orderBy('id', $direction);
    }

    public function consumable(): BelongsTo
    {
        return $this->belongsTo(Consumable::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function checkedOutToUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_out_to_user_id');
    }

    public function isRestock(): bool
    {
        return $this->type === 'restock';
    }

    public function isCheckout(): bool
    {
        return $this->type === 'checkout';
    }

    public function getEvidenceUrl(): ?string
    {
        if (! $this->evidence_file_path) {
            return null;
        }

        return Storage::disk('public')->url($this->evidence_file_path);
    }
}
