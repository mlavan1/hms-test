<?php

namespace App\Http\Controllers\Subscription;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index()
    {
        $subscriptions = Subscription::latest()->get();
        return view('subscription.index', compact('subscriptions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'hospital_name'  => 'required|string|min:2|max:255',
            'hospital_email' => 'nullable|email|max:255',
            'hospital_phone' => 'nullable|string|max:15',
            'plan'           => 'required|in:free_trial,basic,pro,custom',
            'status'         => 'required|in:active,expired,suspended,cancelled',
            'expires_at'     => 'nullable|date',
            'billing_cycle'  => 'nullable|in:monthly,yearly',
            'currency'       => 'nullable|string|max:10',
            'notes'          => 'nullable|string|max:1000',
        ]);

        $modulePricing = [];
        foreach (Subscription::DEFAULT_MODULE_PRICING as $module => $defaultPrice) {
            $modulePricing[$module] = (float) ($request->input("pricing_{$module}") ?? $defaultPrice);
        }

        // Always use form checkboxes for allowed_modules
        $allowedModules = $request->input('allowed_modules', []);

        $subscription = Subscription::create([
            'hospital_name'    => $request->hospital_name,
            'hospital_email'   => $request->hospital_email,
            'hospital_phone'   => $request->hospital_phone,
            'plan'             => $request->plan,
            'allowed_modules'  => $allowedModules,
            'module_pricing'   => $modulePricing,
            'billing_cycle'    => $request->billing_cycle ?? 'monthly',
            'currency'         => $request->currency ?? 'LKR',
            'status'           => $request->status,
            'expires_at'       => $request->expires_at,
            'trial_started_at' => $request->plan === 'free_trial' ? now() : null,
            'notes'            => $request->notes,
        ]);

        $subscription->update(['total_amount' => $subscription->calculateTotal()]);
        $subscription->syncToSettings();

        return redirect()->route('subscription.index')
            ->with('success', 'Subscription created successfully!');
    }

    public function update(Request $request, Subscription $subscription)
    {
        $request->validate([
            'hospital_name'  => 'required|string|min:2|max:255',
            'hospital_email' => 'nullable|email|max:255',
            'hospital_phone' => 'nullable|string|max:15',
            'plan'           => 'required|in:free_trial,basic,pro,custom',
            'status'         => 'required|in:active,expired,suspended,cancelled',
            'expires_at'     => 'nullable|date',
            'billing_cycle'  => 'nullable|in:monthly,yearly',
            'currency'       => 'nullable|string|max:10',
            'notes'          => 'nullable|string|max:1000',
        ]);

        $modulePricing = [];
        foreach (Subscription::DEFAULT_MODULE_PRICING as $module => $defaultPrice) {
            $modulePricing[$module] = (float) ($request->input("pricing_{$module}") ?? $defaultPrice);
        }

        // Always use form checkboxes for allowed_modules
        $allowedModules = $request->input('allowed_modules', []);

        $subscription->update([
            'hospital_name'   => $request->hospital_name,
            'hospital_email'  => $request->hospital_email,
            'hospital_phone'  => $request->hospital_phone,
            'plan'            => $request->plan,
            'allowed_modules' => $allowedModules,
            'module_pricing'  => $modulePricing,
            'billing_cycle'   => $request->billing_cycle ?? 'monthly',
            'currency'        => $request->currency ?? 'LKR',
            'status'          => $request->status,
            'expires_at'      => $request->expires_at,
            'notes'           => $request->notes,
        ]);

        $subscription->update(['total_amount' => $subscription->calculateTotal()]);
        $subscription->syncToSettings();

        return redirect()->route('subscription.index')
            ->with('success', 'Subscription updated successfully!');
    }

    public function extend(Request $request, Subscription $subscription)
    {
        $request->validate(['expires_at' => 'required|date|after:today']);
        $subscription->update([
            'expires_at' => $request->expires_at,
            'status'     => 'active',
        ]);
        $subscription->syncToSettings();

        return redirect()->route('subscription.index')
            ->with('success', 'Subscription extended successfully!');
    }

    public function destroy(Subscription $subscription)
    {
        $subscription->delete();

        return response()->json(['success' => true]);
    }

    public function current()
    {
        $subscription = Subscription::latest()->first();
        return view('subscription.current', compact('subscription'));
    }

    public function expired()
    {
        return view('subscription.expired');
    }

    public function suspended()
    {
        return view('subscription.suspended');
    }

    public function getJson(Subscription $subscription)
    {
        return response()->json($subscription);
    }
}