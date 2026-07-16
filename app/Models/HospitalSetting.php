<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class HospitalSetting extends Model
{
    protected $table = 'tbl_hospital_settings';

    protected $fillable = [
        'hospital_name', 'hospital_code', 'address',
        'city', 'country', 'phone', 'email', 'website',
        'logo', 'registration_number', 'tax_number',
        'currency', 'timezone', 'footer_note',
        'date_format', 'mrn_prefix', 'doctor_id_prefix', 'employee_id_prefix',
        'low_stock_threshold', 'near_expiry_days', 'round_alert_hours',
        'auto_patient_login', 'auto_doctor_login', 'features_enabled',
    ];

    protected function casts(): array
    {
        return [
            'auto_patient_login'  => 'boolean',
            'auto_doctor_login'   => 'boolean',
            'low_stock_threshold' => 'integer',
            'near_expiry_days'    => 'integer',
            'round_alert_hours'   => 'integer',
            'features_enabled'    => 'array',
        ];
    }

    const DEFAULT_FEATURES = [
        'lab'            => true,
        'pharmacy'       => true,
        'billing'        => true,
        'food_intake'    => true,
        'fluid_intake'   => true,
        'staff_rounds'   => true,
        'consent_forms'  => true,
        'referrals'      => true,
        'patient_portal' => true,
        'ward'           => true,
        'reports'        => true,
    ];

    // Singleton — always get first record
    public static function get()
    {
        return static::first() ?? new static([
            'hospital_name'       => 'Hospital MS',
            'currency'            => 'LKR',
            'country'             => 'Sri Lanka',
            'timezone'            => 'Asia/Colombo',
            'date_format'         => 'd M Y',
            'mrn_prefix'          => 'HMS',
            'doctor_id_prefix'    => 'DR',
            'employee_id_prefix'  => 'EMP',
            'low_stock_threshold' => 10,
            'near_expiry_days'    => 30,
            'round_alert_hours'   => 1,
            'auto_patient_login'  => true,
            'auto_doctor_login'   => true,
            'features_enabled'    => self::DEFAULT_FEATURES,
        ]);
    }

    public function isFeatureEnabled(string $key): bool
    {
        $features = $this->features_enabled ?? [];

        return (bool) ($features[$key] ?? true);
    }

    protected static function booted(): void
    {
        static::saved(fn ($settings) => static::refreshCache($settings));
        static::deleted(fn () => Cache::forget('hospital_settings'));
    }

    // Re-caches the settings row and pushes it into config('hospital.*') immediately,
    // so every read path (config() calls, cached view data) reflects a save the moment
    // it happens instead of waiting for the next request's AppServiceProvider boot.
    public static function refreshCache(?self $settings = null): ?self
    {
        $settings ??= static::first();
        Cache::put('hospital_settings', $settings, 300);
        static::applyToConfig($settings);

        return $settings;
    }

    public static function applyToConfig(?self $settings): void
    {
        if (! $settings) {
            return;
        }

        config([
            'hospital.name'               => $settings->hospital_name ?? config('hospital.name'),
            'hospital.currency'           => $settings->currency ?: config('hospital.currency'),
            'hospital.date_format'        => $settings->date_format ?: config('hospital.date_format'),
            'hospital.timezone'           => $settings->timezone ?: config('hospital.timezone'),
            'hospital.mrn_prefix'         => $settings->mrn_prefix ?: config('hospital.mrn_prefix'),
            'hospital.doctor_prefix'      => $settings->doctor_id_prefix ?: config('hospital.doctor_prefix'),
            'hospital.employee_prefix'    => $settings->employee_id_prefix ?: config('hospital.employee_prefix'),
            'hospital.low_stock'          => $settings->low_stock_threshold ?: config('hospital.low_stock'),
            'hospital.near_expiry'        => $settings->near_expiry_days ?: config('hospital.near_expiry'),
            'hospital.round_hours'        => $settings->round_alert_hours ?: config('hospital.round_hours'),
            'hospital.auto_patient_login' => $settings->auto_patient_login ?? config('hospital.auto_patient_login'),
            'hospital.auto_doctor_login'  => $settings->auto_doctor_login ?? config('hospital.auto_doctor_login'),
            'hospital.features'           => $settings->features_enabled ?: config('hospital.features'),
        ]);
    }
}