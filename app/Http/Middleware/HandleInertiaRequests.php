<?php
namespace App\Http\Middleware;
use App\Models\Business;
use Illuminate\Http\Request;
use Inertia\Middleware;
class HandleInertiaRequests extends Middleware {
    protected $rootView = 'app';
    public function version(Request $request): ?string { return parent::version($request); }
    public function share(Request $request): array {
        $user = $request->user();
        $business = null;
        if ($user) {
            if ($user->isSuperadmin()) {
                $actingId = $request->session()->get('acting_business_id');
                $business = $actingId ? Business::find($actingId) : Business::orderBy('id')->first();
            } elseif ($user->role === 'reseller') {
                $actingId = $request->session()->get('acting_business_id');
                $business = $actingId ? Business::where('reseller_id', $user->reseller_id)->find($actingId) : Business::where('reseller_id', $user->reseller_id)->orderBy('id')->first();
            } else {
                $business = $user->business;
            }
        }
        return array_merge(parent::share($request), [
            'auth' => ['user' => $user ? [
                'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role,
                'locale' => $user->locale ?? 'en', 'theme' => $user->theme ?? 'meta-blue', 'reseller_id' => $user->reseller_id ?? null,
            ] : null],
            'locale' => $user?->locale ?? $request->session()->get('locale', 'en'),
            'business' => $business ? [
                'id' => $business->id, 'name' => $business->name, 'category' => $business->category,
                'category_label' => $business->categoryLabel(), 'city' => $business->city,
                'whatsapp_number' => $business->whatsapp_number, 'plan_slug' => $business->plan_slug,
                'plan_active' => $business->planActive(), 'wallet_balance' => (float) $business->wallet_balance,
                'trial_ends_at' => $business->trial_ends_at?->toDateString(),
                'meta_status' => $business->metaConnection?->status ?? 'not_connected',
                'meta_token_warning' => app(\App\Services\MetaOAuthService::class)->tokenWarning($business->metaConnection),
                'whatsapp_status' => $business->whatsappSetting?->status ?? 'not_configured',
                'low_balance_threshold' => (float) ($business->low_balance_threshold ?? 500),
                'new_leads' => $business->leads()->where('status', 'new')->count(),
            ] : null,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ]);
    }
}
