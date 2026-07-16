<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DrugDispensing extends Model
{
    use HasFactory;
    use SoftDeletes;
    protected $table = 'tbl_drug_dispensings';

    protected $fillable = [
        'dispensing_no', 'patient_id', 'prescription_id',
        'dispensed_by', 'dispensed_date', 'total_amount',
        'status', 'notes',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $year  = date('Y');
            $count = static::whereYear('created_at', $year)->count() + 1;
            $model->dispensing_no = 'DIS-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        });
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function prescription()
    {
        return $this->belongsTo(Prescription::class);
    }

    public function dispensedBy()
    {
        return $this->belongsTo(User::class, 'dispensed_by');
    }

    public function items()
    {
        return $this->hasMany(DrugDispensingItem::class, 'dispensing_id');
    }
}