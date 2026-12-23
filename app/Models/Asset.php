<?php

namespace App\Models;

use App\Services\NumberingService;
use App\Traits\HasDataScope;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Asset extends Model
{
    use HasDataScope, LogsActivity, SoftDeletes;

    public const READY_STATUSES = ['Ready to Deploy', 'Ready'];

    public const PLACED_STATUS = 'Placed at Customer';

    private const INACTIVE_REPLACEMENT_STATUSES = ['retired', 'disposed', 'disposal', 'sold', 'for sale'];

    private const AGE_SCORE_DUE = 25;

    private const AGE_SCORE_OVERDUE = 35;

    protected $table = 'assets';

    protected $fillable = [
        'parent_asset_id',
        'product_id',
        'operating_system_id',
        'status_id',
        'vendor_id',
        'asset_tag',
        'serial_number',
        'device_name',
        'user_name',
        'license_windows',
        'license_office',
        'specification',
        'accessories',
        'is_components_stripped',
        'purchase_date',
        'release_date',
        'warranty_expiry_date',
        'purchase_cost',
        'sale_price',
        'buyer_name',
        'sale_date',
        'notes',
        'retired_at',
        'retirement_reason',
        'retirement_notes',
        // These will be managed through checkouts but kept for compatibility
        'assigned_to_user_id',
        'department_id',
        'location_id',
        'current_checkout_id',
    ];

    protected $casts = [
        'is_components_stripped' => 'boolean',
        'purchase_date' => 'date',
        'release_date' => 'date',
        'warranty_expiry_date' => 'date',
        'retired_at' => 'date',
        'replacement_requested_at' => 'datetime',
        'sale_date' => 'date',
        'purchase_cost' => 'decimal:2',
        'sale_price' => 'decimal:2',
    ];

    public function scopeFilter($query, array $filters)
    {
        $normalize = function ($val) {
            if ($val === null || $val === '') {
                return [];
            }
            $arr = is_array($val) ? $val : explode(',', (string) $val);

            return array_values(array_filter(array_map(fn ($v) => is_string($v) ? trim($v) : $v, $arr), fn ($v) => $v !== null && $v !== ''));
        };

        if (! empty($filters['ids'])) {
            $ids = is_array($filters['ids']) ? $filters['ids'] : explode(',', (string) $filters['ids']);
            $ids = array_values(array_filter(array_map('trim', $ids), fn ($v) => $v !== ''));
            if (! empty($ids)) {
                $query->whereIn('assets.id', $ids);
            }
        }
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like) {
                $q->where('assets.asset_tag', 'like', $like)
                    ->orWhere('assets.serial_number', 'like', $like)
                    ->orWhere('assets.device_name', 'like', $like)
                    ->orWhere('assets.user_name', 'like', $like)
                    ->orWhere('assets.notes', 'like', $like)
                    ->orWhere('assets.specification', 'like', $like)
                    ->orWhereHas('product', function ($p) use ($like) {
                        $p->where('name', 'like', $like)
                            ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', $like))
                            ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like));
                    })
                    ->orWhereHas('status', fn ($s) => $s->where('name', 'like', $like))
                    ->orWhereHas('department', fn ($d) => $d->where('name', 'like', $like))
                    ->orWhereHas('location', fn ($l) => $l->where('name', 'like', $like))
                    ->orWhereHas('vendor', fn ($v) => $v->where('name', 'like', $like))
                    ->orWhereHas('assignedToUser', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like))
                    ->orWhereHas('currentCheckout.checkedOutToUser', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like));
            });
        }

        $statusIds = $normalize($filters['status_id'] ?? null);
        if (! empty($statusIds)) {
            $query->whereIn('assets.status_id', $statusIds);
        }

        $deptIds = $normalize($filters['department_id'] ?? null);
        if (! empty($deptIds)) {
            $query->whereIn('assets.department_id', $deptIds);
        }

        $locIds = $normalize($filters['location_id'] ?? null);
        if (! empty($locIds)) {
            $query->whereIn('assets.location_id', $locIds);
        }

        $prodIds = $normalize($filters['product_id'] ?? null);
        if (! empty($prodIds)) {
            $query->whereIn('assets.product_id', $prodIds);
        }

        $vendorIds = $normalize($filters['vendor_id'] ?? null);
        if (! empty($vendorIds)) {
            $query->whereIn('assets.vendor_id', $vendorIds);
        }

        $deprIds = $normalize($filters['depreciation_id'] ?? null);
        if (! empty($deprIds)) {
            $query->whereIn('assets.depreciation_id', $deprIds);
        }

        $catIds = $normalize($filters['category_id'] ?? null);
        if (! empty($catIds)) {
            $query->whereHas('product', fn ($q) => $q->whereIn('category_id', $catIds));
        }

        $brandIds = $normalize($filters['brand_id'] ?? null);
        if (! empty($brandIds)) {
            $query->whereHas('product', fn ($q) => $q->whereIn('brand_id', $brandIds));
        }

        $compIds = $normalize($filters['company_id'] ?? null);
        if (! empty($compIds)) {
            $query->whereHas('department', fn ($q) => $q->whereIn('company_id', $compIds));
        }

        if (! empty($filters['created_from'])) {
            $query->whereDate('assets.created_at', '>=', $filters['created_from']);
        }
        if (! empty($filters['created_to'])) {
            $query->whereDate('assets.created_at', '<=', $filters['created_to']);
        }

        if (! empty($filters['purchase_from'])) {
            $query->whereDate('assets.purchase_date', '>=', $filters['purchase_from']);
        }
        if (! empty($filters['purchase_to'])) {
            $query->whereDate('assets.purchase_date', '<=', $filters['purchase_to']);
        }

        if (isset($filters['cost_min']) && $filters['cost_min'] !== '') {
            $query->where('assets.purchase_cost', '>=', $filters['cost_min']);
        }
        if (isset($filters['cost_max']) && $filters['cost_max'] !== '') {
            $query->where('assets.purchase_cost', '<=', $filters['cost_max']);
        }

        $years = array_filter(array_map('intval', (array) ($filters['year'] ?? [])));
        if (! empty($years)) {
            $query->where(function ($q) use ($years) {
                foreach (array_values($years) as $idx => $year) {
                    $subWhere = function ($sub) use ($year) {
                        $sub->whereYear('assets.release_date', $year)
                            ->orWhere(function ($s2) use ($year) {
                                $s2->whereNull('assets.release_date')
                                    ->whereYear('assets.purchase_date', $year);
                            })
                            ->orWhere(function ($s2) use ($year) {
                                $s2->whereNull('assets.release_date')
                                    ->whereNull('assets.purchase_date')
                                    ->whereYear('assets.created_at', $year);
                            });
                    };

                    if ($idx === 0) {
                        $q->where($subWhere);
                    } else {
                        $q->orWhere($subWhere);
                    }
                }
            });
        }

        $agings = array_filter((array) ($filters['aging'] ?? []));
        if (! empty($agings)) {
            $now = Carbon::now();
            $query->where(function ($q) use ($agings, $now) {
                foreach (array_values($agings) as $idx => $aging) {
                    $agingClause = function ($sub) use ($aging, $now) {
                        switch ($aging) {
                            case '0-1':
                            case 'new':
                                $sub->where('assets.release_date', '>', $now->copy()->subYear())
                                    ->orWhere(function ($s2) use ($now) {
                                        $s2->whereNull('assets.release_date')
                                            ->where('assets.purchase_date', '>', $now->copy()->subYear());
                                    })
                                    ->orWhere(function ($s2) use ($now) {
                                        $s2->whereNull('assets.release_date')
                                            ->whereNull('assets.purchase_date')
                                            ->where('assets.created_at', '>', $now->copy()->subYear());
                                    });
                                break;
                            case '1-2':
                                $sub->whereBetween('assets.release_date', [$now->copy()->subYears(2), $now->copy()->subYear()])
                                    ->orWhere(function ($s2) use ($now) {
                                        $s2->whereNull('assets.release_date')
                                            ->whereBetween('assets.purchase_date', [$now->copy()->subYears(2), $now->copy()->subYear()]);
                                    })
                                    ->orWhere(function ($s2) use ($now) {
                                        $s2->whereNull('assets.release_date')
                                            ->whereNull('assets.purchase_date')
                                            ->whereBetween('assets.created_at', [$now->copy()->subYears(2), $now->copy()->subYear()]);
                                    });
                                break;
                            case '2-3':
                                $sub->whereBetween('assets.release_date', [$now->copy()->subYears(3), $now->copy()->subYears(2)])
                                    ->orWhere(function ($s2) use ($now) {
                                        $s2->whereNull('assets.release_date')
                                            ->whereBetween('assets.purchase_date', [$now->copy()->subYears(3), $now->copy()->subYears(2)]);
                                    })
                                    ->orWhere(function ($s2) use ($now) {
                                        $s2->whereNull('assets.release_date')
                                            ->whereNull('assets.purchase_date')
                                            ->whereBetween('assets.created_at', [$now->copy()->subYears(3), $now->copy()->subYears(2)]);
                                    });
                                break;
                            case '2years':
                                $sub->whereBetween('assets.release_date', [$now->copy()->subYears(4), $now->copy()->subYears(2)])
                                    ->orWhere(function ($s2) use ($now) {
                                        $s2->whereNull('assets.release_date')
                                            ->whereBetween('assets.purchase_date', [$now->copy()->subYears(4), $now->copy()->subYears(2)]);
                                    })
                                    ->orWhere(function ($s2) use ($now) {
                                        $s2->whereNull('assets.release_date')
                                            ->whereNull('assets.purchase_date')
                                            ->whereBetween('assets.created_at', [$now->copy()->subYears(4), $now->copy()->subYears(2)]);
                                    });
                                break;
                            case '3-4':
                                $sub->whereBetween('assets.release_date', [$now->copy()->subYears(4), $now->copy()->subYears(3)])
                                    ->orWhere(function ($s2) use ($now) {
                                        $s2->whereNull('assets.release_date')
                                            ->whereBetween('assets.purchase_date', [$now->copy()->subYears(4), $now->copy()->subYears(3)]);
                                    })
                                    ->orWhere(function ($s2) use ($now) {
                                        $s2->whereNull('assets.release_date')
                                            ->whereNull('assets.purchase_date')
                                            ->whereBetween('assets.created_at', [$now->copy()->subYears(4), $now->copy()->subYears(3)]);
                                    });
                                break;
                            case '4+':
                            case '4years':
                            case 'aged':
                                $sub->where('assets.release_date', '<=', $now->copy()->subYears(4))
                                    ->orWhere(function ($s2) use ($now) {
                                        $s2->whereNull('assets.release_date')
                                            ->where('assets.purchase_date', '<=', $now->copy()->subYears(4));
                                    })
                                    ->orWhere(function ($s2) use ($now) {
                                        $s2->whereNull('assets.release_date')
                                            ->whereNull('assets.purchase_date')
                                            ->where('assets.created_at', '<=', $now->copy()->subYears(4));
                                    });
                                break;
                            case 'fully_depreciated':
                                $sub->whereHas('depreciation', function ($dep) use ($now) {
                                    $dep->whereRaw('TIMESTAMPDIFF(MONTH, COALESCE(assets.release_date, assets.purchase_date, assets.created_at), ?) >= depreciations.months', [$now->format('Y-m-d')]);
                                });
                                break;
                            case 'no_depreciation':
                                $sub->whereNull('assets.depreciation_id');
                                break;
                            case 'warranty_expired':
                                $sub->whereNotNull('assets.warranty_expiry_date')
                                    ->where('assets.warranty_expiry_date', '<', $now->format('Y-m-d'));
                                break;
                            case 'warranty_30d':
                                $sub->whereNotNull('assets.warranty_expiry_date')
                                    ->whereBetween('assets.warranty_expiry_date', [$now->format('Y-m-d'), $now->copy()->addDays(30)->format('Y-m-d')]);
                                break;
                        }
                    };

                    if ($idx === 0) {
                        $q->where($agingClause);
                    } else {
                        $q->orWhere($agingClause);
                    }
                }
            });
        }

        if (! empty($filters['tab'])) {
            switch ($filters['tab']) {
                case 'today':
                    $query->whereDate('assets.created_at', Carbon::today());
                    break;
                case 'draft':
                    $query->whereHas('status', fn ($q) => $q->whereIn('name', ['Draft']));
                    break;
                case 'ready':
                    $query->availableForCheckout()->whereHas('status', fn ($q) => $q->whereIn('name', self::READY_STATUSES));
                    break;
                case 'placed':
                    $query->whereHas('activePlacement');
                    break;
                case 'deployed':
                    $query->whereHas('status', fn ($q) => $q->whereIn('name', ['Deployed', 'Borrowed']));
                    break;
                case 'service':
                    $query->whereHas('status', fn ($q) => $q->whereIn('name', ['Service', 'Maintenance', 'In Repair']));
                    break;
                case 'broken':
                    $query->whereHas('status', fn ($q) => $q->whereIn('name', ['Broken']));
                    break;
                case 'retired':
                    $query->whereHas('status', fn ($q) => $q->whereIn('name', ['Retired', 'Disposal']));
                    break;
                case 'sold':
                    $query->whereHas('status', fn ($q) => $q->whereIn('name', ['Sold', 'For Sale']));
                    break;
                case 'aged':
                    $now4 = Carbon::now()->subYears(4);
                    $query->where(function ($sub) use ($now4) {
                        $sub->where('assets.release_date', '<=', $now4)
                            ->orWhere(function ($s2) use ($now4) {
                                $s2->whereNull('assets.release_date')
                                    ->where('assets.purchase_date', '<=', $now4);
                            });
                    });
                    break;
            }
        }

        return $query;
    }

    // Relationships

    /**
     * The parent asset this asset belongs to (e.g. a keyboard belonging to a laptop).
     */
    public function parentAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'parent_asset_id');
    }

    /**
     * Child assets (peripherals) attached to this asset.
     */
    public function peripherals()
    {
        return $this->hasMany(Asset::class, 'parent_asset_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function operatingSystem(): BelongsTo
    {
        return $this->belongsTo(OperatingSystem::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function assignedToUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function checkedOutToUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function getNameAttribute()
    {
        return $this->device_name ?: ($this->product->name ?? 'Unnamed Asset');
    }

    public function getQuantityAttribute()
    {
        return 1;
    }

    public function getUsefulLifeYearsAttribute(): int
    {
        return (int) ($this->product?->category?->useful_life_years ?: 4);
    }

    public function getDeviceTypeAttribute(): string
    {
        return $this->product?->category?->device_type ?: 'other';
    }

    public function getLifecycleStartAttribute(): ?Carbon
    {
        return $this->release_date ?? $this->purchase_date ?? $this->created_at;
    }

    public function getAgeYearsAttribute(): ?float
    {
        $date = $this->lifecycle_start;

        return $date ? round($date->diffInDays(now()) / 365.25, 1) : null;
    }

    public function getReplacementDueDateAttribute(): ?Carbon
    {
        return $this->lifecycle_start?->copy()->startOfDay()->addYearsNoOverflow($this->useful_life_years);
    }

    public function isDueForReplacement(): bool
    {
        return $this->replacement_due_date?->lte(today()) ?? false;
    }

    public function isReplacementDueSoon(): bool
    {
        $due = $this->replacement_due_date;
        $notice = $this->product?->category?->replacement_notice_months ?? 3;

        return $due && $due->gt(today()) && $due->copy()->subMonthsNoOverflow($notice)->lte(today())
            && $this->isActiveForReplacement();
    }

    public function isActiveForReplacement(): bool
    {
        return ! $this->retired_at && ! $this->sale_date
            && ! in_array(strtolower($this->status?->name ?? ''), self::INACTIVE_REPLACEMENT_STATUSES, true);
    }

    public function replacementRequester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replacement_requested_by');
    }

    public function clearReplacementRequest(): void
    {
        $this->replacement_requested_at = null;
        $this->replacement_requested_by = null;
        $this->replacement_request_reason = null;
    }

    private function replacementAgeScore(): int
    {
        $due = $this->replacement_due_date;
        if (! $due) {
            return 0;
        }

        $today = today();

        return match (true) {
            $due->copy()->addYearNoOverflow()->lte($today) => self::AGE_SCORE_OVERDUE,
            $due->lte($today) => self::AGE_SCORE_DUE,
            $due->copy()->subYearNoOverflow()->lte($today) => 10,
            default => 0,
        };
    }

    public function getReplacementPriorityAttribute(): ?string
    {
        $ageScore = $this->replacementAgeScore();

        if (! $ageScore) {
            return 'Normal';
        }

        $statusName = strtolower($this->status->name ?? '');
        $isTroubled = in_array($statusName, ['broken', 'service', 'maintenance', 'in repair']);

        if ($ageScore === self::AGE_SCORE_OVERDUE || ($ageScore === self::AGE_SCORE_DUE && $isTroubled)) {
            return 'Critical';
        }

        if ($ageScore === self::AGE_SCORE_DUE) {
            return 'High';
        }

        return 'Medium';
    }

    public function getReplacementEvaluationAttribute(): array
    {
        $ageScore = $this->replacementAgeScore();
        $statusName = strtolower(optional($this->status)->name ?? '');
        $isBroken = $statusName === 'broken';
        $isInService = in_array($statusName, ['in repair', 'service', 'service & repair', 'maintenance'], true);

        $maintCount = $this->getAttribute('maintenances_count') !== null
            ? (int) $this->getAttribute('maintenances_count')
            : ($this->relationLoaded('maintenances')
                ? $this->maintenances->count()
                : ($this->exists ? $this->maintenances()->count() : 0));

        $maintCost = array_key_exists('maintenances_sum_cost', $this->attributes)
            ? (float) $this->getAttribute('maintenances_sum_cost')
            : ($this->relationLoaded('maintenances')
                ? (float) $this->maintenances->sum('cost')
                : ($this->exists ? (float) $this->maintenances()->sum('cost') : 0.0));

        $ticketCount = $this->getAttribute('tickets_count') !== null
            ? (int) $this->getAttribute('tickets_count')
            : ($this->relationLoaded('tickets')
                ? $this->tickets->count()
                : ($this->exists ? $this->tickets()->count() : 0));

        $purchaseCost = (float) ($this->purchase_cost ?? 0);
        $costRatio = ($purchaseCost > 0 && $maintCost > 0) ? ($maintCost / $purchaseCost) : 0.0;

        $score = 0;
        $reasons = [];
        if ($this->replacement_requested_at) {
            $reasons[] = 'Manual review';
        }

        if ($isBroken) {
            $score += 45;
            $reasons[] = 'Broken';
        } elseif ($isInService) {
            $score += 35;
            $reasons[] = 'In Repair';
        }

        $score += $ageScore;
        if ($ageScore >= self::AGE_SCORE_DUE) {
            $reasons[] = "Aged {$this->age_years}y";
        }

        if ($maintCount >= 3) {
            $score += 20;
            $reasons[] = "{$maintCount}x Repairs";
        } elseif ($maintCount >= 2) {
            $score += 12;
            $reasons[] = "{$maintCount}x Repairs";
        } elseif ($maintCount === 1) {
            $score += 4;
        }

        if ($costRatio >= 0.5) {
            $score += 20;
            $reasons[] = 'Repair Cost '.round($costRatio * 100).'%';
        } elseif ($costRatio >= 0.3) {
            $score += 10;
            $reasons[] = 'Repair Cost '.round($costRatio * 100).'%';
        }

        if ($ticketCount >= 3) {
            $score += 15;
            $reasons[] = "{$ticketCount} Tickets";
        } elseif ($ticketCount >= 2) {
            $score += 6;
        }

        $score = min(100, $score);
        $isDeployed = $this->isCurrentlyCheckedOut();

        if ($score >= 60 || ($isBroken && $isDeployed) || $ageScore === self::AGE_SCORE_OVERDUE) {
            $tier = 'Critical';
        } elseif ($score >= 30 || $ageScore >= self::AGE_SCORE_DUE || $isBroken || $isInService || $maintCount >= 2 || $ticketCount >= 3) {
            $tier = 'High';
        } elseif ($score >= 15) {
            $tier = 'Medium';
        } else {
            $tier = 'Low';
        }

        return [
            'score' => $score,
            'tier' => $tier,
            'reasons' => $reasons,
            'is_eligible' => count($reasons) > 0,
            'needs_user_swap' => $isDeployed && count($reasons) > 0,
            'maint_count' => $maintCount,
            'maint_cost' => $maintCost,
            'ticket_count' => $ticketCount,
            'cost_ratio' => $costRatio,
        ];
    }

    public function scopeDueForReplacement($query, string|bool|null $deviceType = null)
    {
        $deviceType = $this->normalizeDeviceType($deviceType);

        return $this->applyAgeThresholdFilter($query, $deviceType);
    }

    public function scopeEligibleForReplacement($query, string|bool|null $deviceType = null)
    {
        $deviceType = $this->normalizeDeviceType($deviceType);

        if ($deviceType) {
            $query->whereHas('product.category', fn ($catQuery) => $this->applyDeviceTypeConstraint($catQuery, $deviceType));
        }

        return $query->where(function ($q) use ($deviceType) {
            $q->where(fn ($ageQ) => $this->applyAgeThresholdFilter($ageQ, $deviceType))
                ->orWhereHas('status', fn ($s) => $s->whereIn('name', ['Broken', 'In Repair', 'Service', 'Service & Repair', 'Maintenance']))
                ->orHas('maintenances', '>=', 2)
                ->orHas('tickets', '>=', 3)
                ->orWhereNotNull('assets.replacement_requested_at');
        });
    }

    protected function normalizeDeviceType(string|bool|null $deviceType): ?string
    {
        if ($deviceType === true) {
            return 'laptop';
        }
        if ($deviceType === false || $deviceType === 'all') {
            return null;
        }

        return $deviceType ?: null;
    }

    protected function applyDeviceTypeConstraint($catQuery, string $deviceType): void
    {
        $catQuery->where(function ($dtQ) use ($deviceType) {
            $dtQ->where('device_type', $deviceType);
            if ($deviceType === 'laptop') {
                $dtQ->orWhere('name', 'like', '%laptop%')
                    ->orWhere('name', 'like', '%notebook%')
                    ->orWhere('code', 'NB')
                    ->orWhere('code', 'LP');
            }
        });
    }

    public function scopeReplacementDueSoon($query, string|bool|null $deviceType = null)
    {
        $query->whereNull('assets.retired_at')
            ->whereNull('assets.sale_date')
            ->whereDoesntHave('status', fn ($status) => $status->whereIn(DB::raw('LOWER(name)'), self::INACTIVE_REPLACEMENT_STATUSES));

        return $this->applyAgeThresholdFilter($query, $this->normalizeDeviceType($deviceType), true);
    }

    protected function applyAgeThresholdFilter($query, ?string $deviceType, bool $upcoming = false)
    {
        return $query->where(function ($q) use ($deviceType, $upcoming) {
            $q->whereHas('product.category', function ($category) use ($deviceType, $upcoming) {
                if ($deviceType) {
                    $this->applyDeviceTypeConstraint($category, $deviceType);
                }

                $this->filterReplacementDates($category, $upcoming, 'COALESCE(categories.useful_life_years, 4)', 'categories.replacement_notice_months');
            });

            if (! $deviceType) {
                $q->orWhere(function ($fallback) use ($upcoming) {
                    $fallback->whereDoesntHave('product.category');
                    $this->filterReplacementDates($fallback, $upcoming, '4', '3');
                });
            }
        });
    }

    private function filterReplacementDates($query, bool $upcoming, string $years, string $months): void
    {
        $start = 'DATE(COALESCE(assets.release_date, assets.purchase_date, assets.created_at))';
        $today = today()->toDateString();
        if (DB::connection()->getDriverName() === 'sqlite') {
            // SQLite normally rolls Jan 31 + one month into March. Clamp to the target month.
            $shift = static fn ($date, $offset) => "min(date($date, $offset), date($date, 'start of month', $offset, '+1 month', '-1 day'))";
            $due = $shift($start, "($years || ' years')");
            $alert = $shift($due, "('-' || $months || ' months')");
        } else {
            $due = "DATE_ADD($start, INTERVAL $years YEAR)";
            $alert = "DATE_SUB($due, INTERVAL $months MONTH)";
        }

        if ($upcoming) {
            $query->whereRaw("$alert <= ? AND $due > ?", [$today, $today]);
        } else {
            $query->whereRaw("$due <= ?", [$today]);
        }
    }

    // Display custody separately from the underlying equipment condition.
    public function placementStatus(): string
    {
        $status = $this->status?->name ?? 'Unknown';

        return $this->activePlacement && in_array($status, self::READY_STATUSES, true)
            ? self::PLACED_STATUS : $status;
    }

    public function placements()
    {
        return $this->hasMany(AssetPlacement::class)->latest('id');
    }

    public function activePlacement()
    {
        return $this->hasOne(AssetPlacement::class)->active();
    }

    public function scopePlaceable($query)
    {
        return $query->availableForCheckout()
            ->whereNotNull('department_id')->whereHas('department.company')
            ->whereNull('assigned_to_user_id')->whereNull('replacement_requested_at')
            ->whereNull('retired_at')->whereNull('sale_date')
            ->whereHas('status', fn ($q) => $q->whereIn('name', self::READY_STATUSES))
            ->whereDoesntHave('maintenances', fn ($q) => $q->whereNull('completion_date'))
            ->whereDoesntHave('transfers', fn ($q) => $q->where('status', 'pending'));
    }

    public function currentCheckout(): BelongsTo
    {
        return $this->belongsTo(AssetCheckout::class, 'current_checkout_id');
    }

    public function lastCheckout()
    {
        return $this->hasOne(AssetCheckout::class)->latestOfMany(['checked_out_at', 'id']);
    }

    public function checkouts()
    {
        return $this->hasMany(AssetCheckout::class);
    }

    public function checkoutHistory()
    {
        return $this->hasMany(AssetCheckout::class)->orderBy('checked_out_at', 'desc');
    }

    // Maintenance relationship
    public function maintenances()
    {
        return $this->hasMany(AssetMaintenance::class)->orderBy('start_date', 'desc');
    }

    public function transfers()
    {
        return $this->hasMany(AssetTransfer::class)->orderBy('created_at', 'desc');
    }

    public function custodyEvents()
    {
        return $this->hasMany(CustodyEvent::class)->orderByDesc('occurred_at')->orderByDesc('id');
    }

    // Checkout helper methods
    public function isCurrentlyCheckedOut(): bool
    {
        return $this->currentCheckout !== null &&
               $this->currentCheckout->isCurrentlyCheckedOut();
    }

    public function isOverdue(): bool
    {
        return $this->currentCheckout?->isOverdue() ?? false;
    }

    public function isAvailable(): bool
    {
        return ! $this->isCurrentlyCheckedOut() && ! $this->activePlacement;
    }

    public function getCurrentAssignment()
    {
        if (! $this->isCurrentlyCheckedOut()) {
            return null;
        }

        return [
            'user' => $this->currentCheckout->checkedOutToUser,
            'department' => $this->currentCheckout->department,
            'location' => $this->currentCheckout->location,
            'checked_out_at' => $this->currentCheckout->checked_out_at,
            'checked_out_by' => $this->currentCheckout->checkedOutByUser,
            'notes' => $this->currentCheckout->checkout_notes,
        ];
    }

    public function getUtilizationSummaryAttribute(): array
    {
        $totalMinutes = 0;
        $userDurations = [];

        foreach ($this->checkoutHistory as $h) {
            $start = $h->checked_out_at;
            $end = $h->checked_in_at ?? now();
            if ($start) {
                $diff = $start->diffInMinutes($end);
                $totalMinutes += $diff;
                $uName = $h->checkedOutToUser?->name ?? 'Unknown';
                $userDurations[$uName] = ($userDurations[$uName] ?? 0) + $diff;
            }
        }

        arsort($userDurations);
        $topUser = ! empty($userDurations) ? key($userDurations) : null;
        $topMinutes = ! empty($userDurations) ? current($userDurations) : 0;

        $totalDays = (int) floor($totalMinutes / 1440);
        $totalMonths = (int) floor($totalDays / 30);
        $remainingDays = $totalDays % 30;

        if ($totalMonths >= 12) {
            $totalY = (int) floor($totalMonths / 12);
            $totalM = $totalMonths % 12;
            $totalDisplay = $totalY.'y '.($totalM > 0 ? $totalM.'m' : '');
        } elseif ($totalMonths >= 1) {
            $totalDisplay = $totalMonths.'m '.($remainingDays > 0 ? $remainingDays.'d' : '');
        } else {
            $totalDisplay = $totalDays > 0 ? $totalDays.' days' : '< 1 day';
        }

        $topDays = (int) floor($topMinutes / 1440);
        $topMonths = (int) floor($topDays / 30);
        if ($topMonths >= 1) {
            $topDisplay = $topMonths.' '.Str::plural('month', $topMonths);
        } else {
            $topDisplay = $topDays > 0 ? $topDays.' '.Str::plural('day', $topDays) : '< 1 day';
        }

        return [
            'total_display' => $totalDisplay,
            'top_user' => $topUser,
            'top_display' => $topDisplay,
        ];
    }

    // Scopes
    public function scopeCurrentlyCheckedOut($query)
    {
        return $query->whereNotNull('current_checkout_id');
    }

    public function scopeAvailableForCheckout($query)
    {
        return $query->whereNull('current_checkout_id')->whereDoesntHave('activePlacement');
    }

    public function scopeCheckedOutToUser($query, $userId)
    {
        return $query->whereHas('currentCheckout', function ($q) use ($userId) {
            $q->where('checked_out_to_user_id', $userId)
                ->whereNull('checked_in_at');
        });
    }

    // Generate Asset Tag and Device Name
    protected static function booted(): void
    {
        $generateTags = function (Asset $asset) {
            // Eager-load needed relations from provided IDs when not yet loaded
            if (! $asset->relationLoaded('department') && $asset->department_id) {
                $asset->setRelation('department', Department::query()->with('company')->find($asset->department_id));
            }
            if (! $asset->relationLoaded('product') && $asset->product_id) {
                $asset->setRelation('product', Product::query()->with('category')->find($asset->product_id));
            }

            $companyCode = optional(optional($asset->department)->company)->code; // e.g., DB
            $categoryCode = optional(optional($asset->product)->category)->code;  // e.g., NB
            $departmentCode = optional($asset->department)->code;                  // e.g., IT

            // Generate Asset Tag: company/category/yyMMdd/sequence => DB/NB/251018/001
            if (empty($asset->asset_tag) && $companyCode && $categoryCode) {
                $date = $asset->release_date ? Carbon::parse($asset->release_date) : Carbon::now();
                $dateCode = $date->format('ymd');
                $asset->asset_tag = app(NumberingService::class)->next(
                    'asset_tag', $companyCode.'/'.$categoryCode.'/'.substr($dateCode, 0, 2),
                    'assets', 'asset_tag', $companyCode.'/'.$categoryCode.'/'.$dateCode.'/',
                    $companyCode.'/'.$categoryCode.'/'.substr($dateCode, 0, 2)
                );
            }

            // Generate Device Name: companycodecategorycodedepartment-sequence => DBNBIT-001
            if (empty($asset->device_name) && $companyCode && $categoryCode && $departmentCode) {
                $prefix = $companyCode.$categoryCode.$departmentCode;
                $asset->device_name = app(NumberingService::class)->next('device_name', $prefix, 'assets', 'device_name', $prefix.'-');
            }
        };

        static::creating($generateTags);
        static::updating($generateTags);
        static::deleting(function (Asset $asset) {
            if ($asset->activePlacement()->exists()) {
                throw ValidationException::withMessages(['asset_id' => 'Return the customer placement before deleting this asset.']);
            }
        });
        static::updating(function (Asset $asset) {
            if ($asset->isDirty(['status_id', 'department_id', 'location_id', 'assigned_to_user_id', 'current_checkout_id', 'retired_at', 'sale_date'])
                && $asset->activePlacement()->exists()) {
                $asset->unsetRelation('status');
                if (! $asset->isActiveForReplacement() || $asset->isDirty(['department_id', 'location_id'])
                    || $asset->current_checkout_id || $asset->assigned_to_user_id) {
                    throw ValidationException::withMessages(['asset_id' => 'Return the customer placement before moving, assigning or retiring this asset.']);
                }
            }
            if ($asset->replacement_requested_at && $asset->isDirty(['retired_at', 'sale_date', 'status_id'])) {
                $asset->unsetRelation('status');
                if (! $asset->isActiveForReplacement()) {
                    $asset->clearReplacementRequest();
                }
            }
        });
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function components(): BelongsToMany
    {
        return $this->belongsToMany(Component::class, 'component_asset')
            ->withPivot(['qty', 'checked_out_at'])
            ->withTimestamps();
    }

    public function depreciation()
    {
        return $this->belongsTo(Depreciation::class);
    }

    public function getBookValueAttribute(): ?float
    {
        if (! $this->purchase_cost || ! $this->depreciation || ! $this->release_date) {
            return $this->purchase_cost ? (float) $this->purchase_cost : null;
        }

        $months = (int) $this->depreciation->months;
        if ($months <= 0) {
            return (float) $this->purchase_cost;
        }

        $perMonth = (float) $this->purchase_cost / $months;
        $elapsed = $this->release_date->diffInMonths(now());
        $depreciated = $perMonth * min($elapsed, $months);

        return max(0, (float) $this->purchase_cost - $depreciated);
    }

    public function installedComponents(): HasMany
    {
        return $this->hasMany(Component::class, 'assigned_asset_id');
    }
}
