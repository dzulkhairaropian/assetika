<?php

namespace App\Models;

use App\Services\NumberingService;
use App\Traits\LogsActivity;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Component extends Model
{
    use LogsActivity;

    public const STATUS_GROUPS = [
        'ready' => ['Ready', 'Ready to Deploy', 'Available', 'In Stock'],
        'installed' => ['Installed', 'Deployed'],
        'service' => ['In Repair', 'Service', 'Maintenance'],
        'scrapped' => ['Scrapped', 'Broken', 'Retired'],
    ];

    protected $fillable = [
        'component_tag',
        'name',
        'product_id',
        'assigned_asset_id',
        'status_id',
        'status',
        'category_id',
        'manufacturer',
        'model_number',
        'serial',
        'qty',
        'min_qty',
        'purchase_cost',
        'purchase_date',
        'release_date',
        'warranty_months',
        'vendor_id',
        'location_id',
        'notes',
        'image',
    ];

    protected static function booted()
    {
        $generateTag = function ($component) {
            if (empty($component->component_tag)) {
                $userCompanyCode = auth()->user()?->company?->code ?? Company::first()?->code ?? 'DB';
                $companyCode = strtoupper(trim($userCompanyCode));

                $category = $component->category ?? ($component->category_id ? Category::find($component->category_id) : null);
                $catRaw = $category?->code ?: ($category?->name ?: 'COMP');
                $categoryCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $catRaw), 0, 4));
                if (empty($categoryCode)) {
                    $categoryCode = 'COMP';
                }

                $date = $component->purchase_date ? Carbon::parse($component->purchase_date) : ($component->release_date ? Carbon::parse($component->release_date) : now());
                $dateCode = $date->format('ymd');

                $component->component_tag = app(NumberingService::class)->next(
                    'component_tag', $companyCode.'/'.$categoryCode.'/'.substr($dateCode, 0, 2),
                    'components', 'component_tag', $companyCode.'/'.$categoryCode.'/'.$dateCode.'/',
                    $companyCode.'/'.$categoryCode.'/'.substr($dateCode, 0, 2)
                );
            }
        };

        static::creating($generateTag);
        static::updating($generateTag);
    }

    protected $casts = [
        'qty' => 'integer',
        'min_qty' => 'integer',
        'purchase_cost' => 'decimal:2',
        'purchase_date' => 'date',
        'release_date' => 'date',
        'warranty_months' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    public function inventoryStatus(): string
    {
        // Legacy rows store a text status in a column with the same name as the relation.
        if ($this->assigned_asset_id) {
            return 'Installed';
        }

        return $this->getRelationValue('status')?->name ?? $this->status ?? 'Ready';
    }

    public function canInstall(): bool
    {
        return $this->qty > 0 && in_array($this->inventoryStatus(), self::STATUS_GROUPS['ready'], true);
    }

    public function scopeInventoryTab($query, ?string $tab)
    {
        if ($tab === 'today') {
            return $query->whereDate('components.created_at', today());
        }

        $names = self::STATUS_GROUPS[$tab] ?? null;
        if (! $names) {
            return $query;
        }

        return $query->where(function ($group) use ($tab, $names) {
            if ($tab === 'installed') {
                $group->whereNotNull('assigned_asset_id')->orWhere(function ($q) use ($names) {
                    $this->filterStatus($q, $names);
                });
            } else {
                $group->whereNull('assigned_asset_id');
                if ($tab === 'ready') {
                    $group->where('qty', '>', 0);
                }
                $this->filterStatus($group, $names);
            }
        });
    }

    private function filterStatus($query, array $names): void
    {
        $query->where(fn ($q) => $q->whereHas('status', fn ($status) => $status->whereIn('name', $names))
            ->orWhere(fn ($legacy) => $legacy->whereNull('status_id')->whereIn('components.status', $names)));
    }

    public function assignedAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'assigned_asset_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function assets(): BelongsToMany
    {
        return $this->belongsToMany(Asset::class, 'component_asset')
            ->withPivot(['qty', 'checked_out_at'])
            ->withTimestamps();
    }

    public function custodyEvents(): HasMany
    {
        return $this->hasMany(CustodyEvent::class)->orderByDesc('occurred_at')->orderByDesc('id');
    }

    public function availableQty(): int
    {
        $checkedOut = $this->assets()->sum('component_asset.qty');

        return $this->qty - $checkedOut;
    }
}
