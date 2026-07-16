<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class OpdToken extends Model
{
    use HasFactory;

    protected $table = 'tbl_opd_tokens';

    protected $fillable = [
        'token_no', 'patient_id', 'doctor_id', 'appointment_id', 'token_date',
        'status', 'queue_position', 'estimated_time', 'called_at',
        'completed_at', 'notes',
    ];

    protected $casts = [
        'token_date'   => 'date',
        'called_at'    => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($token) {
            $today = date('Ymd');
            $count = static::whereDate('token_date', today())->count() + 1;
            $token->token_no = 'T-' . $today . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);
        });
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }
}
