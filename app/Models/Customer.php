<?php

namespace App\Models;

use App\Traits\HasDataScope;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasDataScope;

    protected $fillable = ['company_id', 'name'];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function sites()
    {
        return $this->hasMany(CustomerSite::class);
    }
}
