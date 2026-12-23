<?php

namespace App\Models;

use App\Traits\HasDataScope;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class AssetPlacement extends Model
{
    use HasDataScope, LogsActivity;

    public const PURPOSES = [
        'instrument' => 'Instrument support',
        'temporary' => 'Temporary loan',
        'contract' => 'Long-term contract',
    ];

    public const DUE_DAYS = 30;

    protected $fillable = [
        'company_id', 'asset_id', 'customer_site_id', 'internal_pic_id', 'created_by', 'replaces_id',
        'customer_pic', 'contact', 'purpose', 'instrument', 'notes', 'placed_at', 'expected_return_date',
        'handover_number', 'handover_snapshot', 'signed_path', 'returned_by', 'returned_at',
        'return_number', 'return_condition', 'received_by', 'active',
    ];

    protected $casts = [
        'handover_snapshot' => 'array',
        'active' => 'boolean',
        'placed_at' => 'date',
        'returned_at' => 'date',
        'expected_return_date' => 'date',
    ];

    public function asset()
    {
        return $this->belongsTo(Asset::class)->withTrashed();
    }

    public function site()
    {
        return $this->belongsTo(CustomerSite::class, 'customer_site_id');
    }

    public function internalPic()
    {
        return $this->belongsTo(User::class, 'internal_pic_id');
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function documents()
    {
        return $this->hasMany(PlacementDocument::class);
    }

    public function handovers()
    {
        return $this->documents()->whereIn('kind', array_keys(PlacementDocument::HANDOVERS));
    }

    public function hasOriginalHandover(): bool
    {
        return ! ($this->handover_snapshot['split_handovers'] ?? false);
    }

    /** Keep a signed handover printable with its original details after the live placement is corrected. */
    public function forDocument(string $kind): self
    {
        $saved = $this->handover_snapshot['archived_details'][$kind] ?? null;

        return $saved ? (clone $this)->fill($saved) : $this;
    }

    public function previousPlacement()
    {
        return $this->belongsTo(self::class, 'replaces_id');
    }

    public function replacement()
    {
        return $this->hasOne(self::class, 'replaces_id');
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function scopeForTab($query, string $tab)
    {
        return match ($tab) {
            'active' => $query->active(),
            'returned' => $query->whereNotNull('returned_at'),
            'overdue' => $query->active()->where('expected_return_date', '<', today()->toDateString()),
            'due' => $query->active()->where('expected_return_date', '>=', today()->toDateString())
                ->where('expected_return_date', '<', today()->addDays(self::DUE_DAYS + 1)->toDateString()),
            default => $query,
        };
    }

    public function getStateAttribute(): string
    {
        return match (true) {
            (bool) $this->returned_at => 'Returned',
            $this->expected_return_date?->lt(today()) => 'Overdue',
            $this->expected_return_date?->lte(today()->addDays(self::DUE_DAYS)) => 'Due Soon',
            default => 'Active',
        };
    }
}
