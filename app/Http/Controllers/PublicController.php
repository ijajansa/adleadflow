<?php
namespace App\Http\Controllers;

use App\Models\Plan;
use Inertia\Inertia;

class PublicController extends Controller
{
    public function home()
    {
        return Inertia::render('public/landing', [
            'plans' => Plan::where('is_active', true)->orderBy('price_monthly')->get(),
            'categories' => collect(config('adleadflow.categories'))->map(fn ($c, $k) => ['value' => $k, 'label' => $c['label']])->values(),
        ]);
    }

    public function pricing()
    {
        return Inertia::render('public/pricing', [
            'plans' => Plan::where('is_active', true)->orderBy('price_monthly')->get(),
        ]);
    }

    public function privacy()
    {
        return Inertia::render('public/privacy');
    }
}
