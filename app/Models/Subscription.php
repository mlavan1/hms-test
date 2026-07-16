<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Subscription extends Model
{
    protected $table = 'tbl_subscriptions';

    protected $fillable = [
        'hospital_name', 'hospital_email', 'hospital_phone',
        'plan', 'allowed_modules', 'module_pricing',
        'total_amount', 'billing_cycle', 'currency',
        'trial_started_at', 'expires_at', 'status', 'notes',
    ];

    protected $casts = [
        'allowed_modules' => 'array',
        'module_pricing'  => 'array',
        'expires_at'      => 'datetime',
        'trial_started_at'=> 'datetime',
    ];

    const DEFAULT_MODULE_PRICING = [
        'lab'           => 500,
        'pharmacy'      => 800,
        'billing'       => 600,
        'ward'          => 700,
        'food_intake'   => 300,
        'fluid_intake'  => 300,
        'staff_rounds'  => 400,
        'consent_forms' => 350,
        'referrals'     => 350,
        'reports'       => 500,
        'patient_portal'=> 400,
    ];

    const PLAN_MODULES = [
        'free_trial' => ['lab','pharmacy','billing','ward','food_intake','fluid_intake','staff_rounds','consent_forms','referrals','reports','patient_portal'],
        'basic'      => ['billing','patient_portal'],
        'pro'        => ['lab','pharmacy','billing','ward','food_intake','fluid_intake','staff_rounds','consent_forms','referrals','reports','patient_portal'],
        'custom'     => [],
    ];

    const PLAN_PRICING = [
        'free_trial' => 0,
        'basic'      => 1200,
        'pro'        => 4700,
        'custom'     => null,
    ];

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->expires_at && $this->expires_at->isFuture();
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function daysRemaining(): int
    {
        if (!$this->expires_at) return 0;
        return max(0, (int) now()->diffInDays($this->expires_at, false));
    }

    public function getAllowedModules(): array
    {
        // Always use saved allowed_modules if set
        if (!empty($this->allowed_modules)) {
            return $this->allowed_modules;
        }
        // Fallback to plan defaults
        return self::PLAN_MODULES[$this->plan] ?? [];
    }

    public function isModuleAllowed(string $module): bool
    {
        return in_array($module, $this->getAllowedModules());
    }

    public function calculateTotal(): float
    {
        $pricing = $this->module_pricing ?? self::DEFAULT_MODULE_PRICING;
        $modules = $this->getAllowedModules();
        $total   = 0;
        foreach ($modules as $module) {
            $total += $pricing[$module] ?? 0;
        }
        return $total;
    }

    public function syncToSettings(): void
    {
        $settings = HospitalSetting::first();
        if (!$settings) return;

        $allowedModules = $this->getAllowedModules();
        $allModules     = array_keys(self::DEFAULT_MODULE_PRICING);

        $features = [];
        foreach ($allModules as $module) {
            $features[$module] = in_array($module, $allowedModules);
        }

        $settings->update(['features_enabled' => $features]);
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::refreshCurrent());
        static::deleted(fn () => static::refreshCurrent());
    }

    // Recomputes "the current subscription" (latest row) and pushes it into
    // config('hospital.subscription.*') immediately on any save/delete.
    public static function refreshCurrent(): ?self
    {
        $current = static::latest()->first();
        Cache::put('current_subscription', $current, 300);
        static::applyToConfig($current);

        return $current;
    }

    public static function applyToConfig(?self $subscription): void
    {
        if (! $subscription) {
            return;
        }

        config([
            'hospital.subscription.plan'       => $subscription->plan,
            'hospital.subscription.status'     => $subscription->status,
            'hospital.subscription.expires_at' => $subscription->expires_at,
            'hospital.subscription.modules'    => $subscription->getAllowedModules(),
        ]);
    }
}