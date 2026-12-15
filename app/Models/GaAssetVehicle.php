<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GaAssetVehicle extends Model
{
    protected $fillable = [
        'asset_id',
        'license_plate',
        'chassis_number',
        'engine_number',
        'bpkb_number',
        'stnk_number',
        'tax_due_date',
        'plate_expiry_date',
        'last_service_date',
        'last_odometer',
        'insurance_policy_number',
        'insurance_expiry_date',
        'fuel_consumption',
    ];

    protected $casts = [
        'tax_due_date' => 'date',
        'plate_expiry_date' => 'date',
        'last_service_date' => 'date',
        'insurance_expiry_date' => 'date',
        'fuel_consumption' => 'decimal:2',
    ];

    public function asset()
    {
        return $this->belongsTo(GaAsset::class);
    }
}
