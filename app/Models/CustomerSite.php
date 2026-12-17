<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerSite extends Model
{
    protected $fillable = ['name', 'address'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function placements()
    {
        return $this->hasMany(AssetPlacement::class);
    }
}
