<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;
use App\Models\HospitalSetting;
use App\Models\Subscription;
use Laravel\Fortify\Fortify;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::useStyleTagAttributes(function (?string $src, string $url, ?array $chunk, ?array $manifest) {
            if ($src !== null) {
                return [
                    'class' => preg_match("/(resources\/assets\/vendor\/scss\/(rtl\/)?core)-?.*/i", $src) ? 'template-customizer-core-css' : (preg_match("/(resources\/assets\/vendor\/scss\/(rtl\/)?theme)-?.*/i", $src) ? 'template-customizer-theme-css' : '')
                ];
            }
            return [];
        });

Fortify::redirects('login', function () {
    $user = auth()->user();
    if ($user->hasRole('super_admin'))   return '/';
    if ($user->hasRole('admin'))         return '/';
    if ($user->hasRole('doctor'))        return '/';
    if ($user->hasRole('receptionist'))  return '/';
    if ($user->hasRole('lab_assistant')) return '/';
    if ($user->hasRole('pharmacist'))    return '/';
    if ($user->hasRole('nurse'))         return '/';
    if ($user->hasRole('staff'))         return '/';
    if ($user->hasRole('patient'))       return '/';
    return '/';
});

if (! (app()->runningInConsole() && app()->environment('testing'))) {
    try {
        if (Schema::hasTable('tbl_subscriptions') && Subscription::count() === 0) {
            Subscription::create([
                'hospital_name'    => config('app.name', 'HMS'),
                'plan'             => 'free_trial',
                'trial_started_at' => now(),
                'expires_at'       => now()->addDays(14),
                'status'           => 'active',
            ]);
        }
    } catch (\Throwable $e) {
        
    }
}

if (app()->runningInConsole()) {
    return;
}

try {
    if (Schema::hasTable('tbl_hospital_settings')) {
        $settings = Cache::get('hospital_settings');
        $settings ? HospitalSetting::applyToConfig($settings) : HospitalSetting::refreshCache();
    }

    if (Schema::hasTable('tbl_subscriptions')) {
        $subscription = Cache::get('current_subscription');
        $subscription ? Subscription::applyToConfig($subscription) : Subscription::refreshCurrent();
    }
} catch (\Throwable $e) {
   
}
    }


}
