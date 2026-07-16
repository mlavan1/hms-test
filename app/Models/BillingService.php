<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BillingService extends Model
{
    use HasFactory;

    protected $table = 'tbl_billing_services';

    protected $fillable = [
        'service_code', 'service_name',
        'category', 'price', 'description', 'status',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $count = static::count() + 1;
            $model->service_code = 'SVC-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        });
    }

    /** Scope: active records. */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
