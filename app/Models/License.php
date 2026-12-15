<?php

namespace App\Models;

use App\Services\NumberingService;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class License extends Model
{
    use LogsActivity;

    protected $fillable = [
        'license_tag',
        'company_id',
        'name',
        'product_key',
        'seats',
        'license_email',
        'manufacturer',
        'purchase_date',
        'expiration_date',
        'purchase_cost',
        'notes',
    ];

    protected static function booted(): void
    {
        $generateTag = function (License $license) {
            if (blank($license->license_tag)) {
                $license->company_id ??= auth()->user()?->company_id;
                $license->company_id ??= Company::whereNotNull('code')->where('code', '!=', '')->count() === 1
                    ? Company::whereNotNull('code')->where('code', '!=', '')->value('id') : null;
                $companyCode = $license->company_id ? Company::find($license->company_id)?->code : null;
                $companyCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $companyCode)) ?: 'UNK';
                $dateCode = ($license->purchase_date ?? now())->format('ymd');
                $license->license_tag = app(NumberingService::class)->next(
                    'license_tag', $companyCode.'/LIC/'.substr($dateCode, 0, 2),
                    'licenses', 'license_tag', $companyCode.'/LIC/'.$dateCode.'/',
                    $companyCode.'/LIC/'.substr($dateCode, 0, 2)
                );
            }
        };

        static::creating($generateTag);
        static::updating(function (License $license) use ($generateTag) {
            if ($license->isDirty('company_id') && ! $license->isDirty('license_tag')
                && preg_match('/^[A-Z0-9]+\/LIC\/\d{6}\/\d+$/', (string) $license->license_tag)) {
                $license->license_tag = null;
            }
            $generateTag($license);
        });
    }

    protected $casts = [
        'company_id' => 'integer',
        'seats' => 'integer',
        'purchase_date' => 'date',
        'expiration_date' => 'date',
        'purchase_cost' => 'decimal:2',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function seats(): HasMany
    {
        return $this->hasMany(LicenseSeat::class);
    }

    public function activeSeats(): HasMany
    {
        return $this->seats()->whereNull('checked_in_at');
    }

    public function availableSeats(): int
    {
        return max(0, (int) $this->attributes['seats'] - $this->activeSeats()->count());
    }

    public function users(): MorphToMany
    {
        return $this->morphedByMany(User::class, 'assigned_to', 'license_seats')
            ->wherePivotNull('checked_in_at')
            ->withPivot(['checked_out_at', 'checked_in_at', 'notes'])
            ->withTimestamps();
    }

    public function assets(): MorphToMany
    {
        return $this->morphedByMany(Asset::class, 'assigned_to', 'license_seats')
            ->wherePivotNull('checked_in_at')
            ->withPivot(['checked_out_at', 'checked_in_at', 'notes'])
            ->withTimestamps();
    }
}
