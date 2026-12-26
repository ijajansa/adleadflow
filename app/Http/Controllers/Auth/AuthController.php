<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\MetaConnection;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AuthController extends Controller
{
    public function loginForm()
    {
        if (auth()->check()) return redirect(auth()->user()->role==='reseller'?'/reseller':'/dashboard');
        return Inertia::render('auth/login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required']);
        if (!Auth::attempt($data, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Wrong email or password. Please try again.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        return redirect()->intended(auth()->user()->role==='reseller'?'/reseller':'/dashboard');
    }

    public function registerForm(\Illuminate\Http\Request $request)
    {
        return Inertia::render('auth/register', [
            'ref' => $request->query('ref'),
            'categories' => collect(config('adleadflow.categories'))->map(fn ($c, $k) => ['value' => $k, 'label' => $c['label']])->values(),
        ]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'business_name' => 'required|string|max:120',
            'category' => ['required', Rule::in(array_keys(config('adleadflow.categories')))],
            'city' => 'required|string|max:80',
            'whatsapp_number' => 'required|string|regex:/^[6-9]\d{9}$/', 'ref'=>'nullable|string|max:30',
        ], ['whatsapp_number.regex' => 'Enter a correct 10-digit WhatsApp mobile number.']);

        $reseller = !empty($data['ref']) && \Illuminate\Support\Facades\Schema::hasTable('resellers')
            ? \App\Models\Reseller::where('code', $data['ref'])->where('status','active')->first() : null;
        $business = Business::create([
            'reseller_id' => $reseller?->id,
            'name' => $data['business_name'], 'category' => $data['category'], 'city' => $data['city'],
            'whatsapp_number' => $data['whatsapp_number'], 'plan_slug' => 'trial',
            'trial_ends_at' => now()->addDays(14), 'wallet_balance' => 0, 'status' => 'active',
        ]);
        $user = User::create([
            'business_id' => $business->id, 'name' => $data['name'], 'email' => $data['email'],
            'phone' => $data['whatsapp_number'], 'role' => 'owner', 'password' => Hash::make($data['password']),
        ]);
        MetaConnection::create(['business_id' => $business->id, 'mode' => 'own', 'status' => 'not_connected']);
        Auth::login($user);
        return redirect('/dashboard')->with('success', 'Welcome to AdLeadFlow! Your 14-day free trial has started. Create your first ad now.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
