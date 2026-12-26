<?php
namespace App\Http\Controllers\Concerns;
use App\Models\Business;
use Illuminate\Http\Request;
/** Superadmin parity: superadmin acts on the selected business, everyone else on their own. */
trait CurrentBusiness {
    protected function business(Request $request): Business {
        $user = $request->user();
        if ($user->isSuperadmin()) {
            $id = $request->session()->get('acting_business_id');
            $business = $id ? Business::find($id) : Business::orderBy('id')->first();
            abort_if(!$business, 404, 'No business exists yet. Register a business first.');
            return $business;
        }
        if ($user->role === 'reseller') {
            $id = $request->session()->get('acting_business_id');
            $business = $id ? Business::where('reseller_id', $user->reseller_id)->find($id) : Business::where('reseller_id', $user->reseller_id)->orderBy('id')->first();
            abort_if(!$business, 404, 'No client business yet. Add a client from the Reseller panel.');
            return $business;
        }
        abort_if(!$user->business, 403, 'No business linked to your account.');
        return $user->business;
    }
}
