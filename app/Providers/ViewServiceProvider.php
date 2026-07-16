<?php

namespace App\Providers;

use App\Models\Drug;
use App\Models\HospitalSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ViewServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        /*
         * PERFORMANCE NOTE: View::composer('*') fires for EVERY rendered view,
         * including every @include/partial — previously that meant the two
         * Drug COUNT queries below ran dozens of times per request.
         *
         * Fix: everything here is memoized per-request (static $shared) so the
         * work happens exactly once, and the drug counters are additionally
         * cached for 60s and scoped to the few views that render them.
         */
        View::composer('*', function ($view) {
            static $shared = null;

            if ($shared === null) {
                $subscription = Cache::get('current_subscription');

                $shared = [
                    'hospitalSettings'     => Cache::get('hospital_settings') ?? HospitalSetting::get(),
                    'hospitalFeatures'     => config('hospital.features', HospitalSetting::DEFAULT_FEATURES),
                    'currentRole'          => auth()->user()?->roles->first()?->name ?? 'guest',
                    'currentSubscription'  => $subscription,
                    'subscriptionDaysLeft' => $subscription ? $subscription->daysRemaining() : 0,
                ];
            }

            $view->with($shared);
        });

        // Dashboard detail-modal data — one cached payload instead of ~40 inline blade queries.
        View::composer('admin.dashboard', function ($view) {
            $view->with('detailStats', app(\App\Services\DashboardService::class)->detailStats());
        });

        // Drug alert counters — only the views that render them, cached 60s.
        View::composer([
            'layouts.sections.menu.verticalMenu',
            'blood-bank.index',
            'pharmacy.drugs.index',
        ], function ($view) {
            $view->with('lowStockCount', Cache::remember('alerts.low_stock_count', 60, fn() =>
                Drug::where('current_stock', '<=', config('hospital.low_stock', 10))
                    ->where('status', 'active')
                    ->count()
            ));

            $view->with('nearExpiryCount', Cache::remember('alerts.near_expiry_count', 60, fn() =>
                Drug::whereNotNull('expiry_date')
                    ->whereDate('expiry_date', '<=', now()->addDays(config('hospital.near_expiry', 30)))
                    ->whereDate('expiry_date', '>=', now())
                    ->where('status', 'active')
                    ->count()
            ));
        });

        // Sidebar menu badges — previously inline queries in verticalMenu.blade.php.
        View::composer('layouts.sections.menu.verticalMenu', function ($view) {
            $view->with('pendingLabCount', Cache::remember('alerts.pending_lab_count', 60, fn() =>
                \App\Models\LabOrder::where('status', 'pending')->count()
            ));
            $view->with('openInvoiceCount', Cache::remember('alerts.open_invoice_count', 60, fn() =>
                \App\Models\Invoice::whereIn('status', ['sent', 'partial', 'overdue'])->count()
            ));
        });
    }
}
