<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class LabTest extends Model
{
    use HasFactory;
    protected $table = 'tbl_lab_tests';

    protected $fillable = [
        'test_code', 'test_name', 'category',
        'sample_type', 'price', 'unit',
        'normal_range_male', 'normal_range_female',
        'description', 'status',
    ];

    public function orderItems()
    {
        return $this->hasMany(LabOrderItem::class);
    }

    public function results()
    {
        return $this->hasMany(LabResult::class);
    }

    protected static function boot()
{
    parent::boot();
    static::creating(function ($model) {
        $count = static::count() + 1;
        $model->test_code = 'LT-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    });
}
}