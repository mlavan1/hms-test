<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Drug extends Model
{
    use HasFactory;
    protected $table = 'tbl_drugs';

    protected $fillable = [
        'drug_code', 'drug_name', 'generic_name',
        'category', 'form', 'strength',
        'manufacturer', 'unit_price', 'min_stock_level',
        'current_stock', 'expiry_date', 'status',
    ];

    protected $casts = [
        'expiry_date' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $count = static::count() + 1;
            $model->drug_code = 'DRG-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        });
    }

    public function stocks()
    {
        return $this->hasMany(DrugStock::class);
    }

    public function dispensingItems()
    {
        return $this->hasMany(DrugDispensingItem::class);
    }

    // Low stock check
    public function isLowStock()
    {
        return $this->current_stock <= $this->min_stock_level;
    }

    // Expiry check — within the configured near-expiry window
    public function isNearExpiry()
    {
        $nearExpiryDays = config('hospital.near_expiry', 30);

        return $this->expiry_date
            && !$this->expiry_date->isPast()
            && $this->expiry_date->diffInDays(now()) <= $nearExpiryDays;
    }

    // Expired check
    public function isExpired()
    {
        return $this->expiry_date && $this->expiry_date->isPast();
    }

    /** Scope: active records. */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
