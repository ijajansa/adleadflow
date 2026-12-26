<?php
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\Phase2Controller;
use App\Http\Controllers\Phase3Controller;
use App\Http\Controllers\Phase4Controller;
use App\Http\Controllers\Phase5Controller;
use App\Http\Controllers\Phase6Controller;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Public
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/pricing', [PublicController::class, 'pricing'])->name('pricing');
Route::get('/privacy', [PublicController::class, 'privacy'])->name('privacy');
Route::get('/sitemap.xml', function () {
    $urls = ['/', '/pricing', '/privacy', '/register', '/login'];
    $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($urls as $u) $xml .= '<url><loc>' . url($u) . '</loc></url>';
    return response($xml . '</urlset>', 200, ['Content-Type' => 'application/xml']);
});
Route::get('/robots.txt', fn () => response("User-agent: *\nAllow: /\nDisallow: /dashboard\nDisallow: /admin\nSitemap: " . url('/sitemap.xml') . "\n", 200, ['Content-Type' => 'text/plain']));
Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Webhooks (no session; signature-verified)
Route::get('/webhooks/meta-leads', [WebhookController::class, 'verifyMeta']);
Route::post('/webhooks/meta-leads', [WebhookController::class, 'metaLeads']);
Route::post('/webhooks/razorpay', [WebhookController::class, 'razorpay']);
Route::get('/webhooks/whatsapp', [WebhookController::class, 'verifyWhatsapp']);
Route::post('/webhooks/whatsapp', [WebhookController::class, 'whatsappStatus']);

// Panel — owner, staff, superadmin (parity via acting business)
Route::middleware(['auth', 'role:owner,staff,superadmin,reseller'])->group(function () {
    Route::get('/appearance', [Phase6Controller::class, 'appearance'])->name('appearance');
    Route::post('/appearance', [Phase6Controller::class, 'saveAppearance']);
    Route::get('/reseller', [Phase5Controller::class, 'index'])->middleware('role:reseller,superadmin')->name('reseller');
    Route::post('/reseller/clients', [Phase5Controller::class, 'createClient'])->middleware('role:reseller,superadmin');
    Route::post('/reseller/act-as/{business}', [Phase5Controller::class, 'actAs'])->middleware('role:reseller,superadmin');
    Route::get('/dashboard', [PanelController::class, 'dashboard'])->name('dashboard');
    Route::get('/lead-alerts', [PanelController::class, 'leadAlerts']);
    Route::get('/campaigns', [PanelController::class, 'campaigns'])->name('campaigns');
    Route::get('/campaigns/new', [PanelController::class, 'campaignWizard'])->name('campaigns.new');
    Route::post('/campaigns', [PanelController::class, 'storeCampaign']);
    Route::post('/campaigns/{campaign}/toggle', [PanelController::class, 'toggleCampaign']);
    Route::post('/campaigns/{campaign}/budget', [PanelController::class, 'updateBudget']);
    Route::post('/campaigns/{campaign}/duplicate', [PanelController::class, 'duplicateCampaign']);
    Route::post('/campaigns/{campaign}/simulate', [PanelController::class, 'simulateCampaign']);
    Route::get('/leads', [PanelController::class, 'leads'])->name('leads');
    Route::post('/leads/{lead}/status', [PanelController::class, 'updateLeadStatus']);
    Route::get('/automation', [PanelController::class, 'automation'])->name('automation');
    Route::post('/automation/run', [PanelController::class, 'runAutomation']);
    Route::post('/automation/suggestions/{suggestion}/decide', [PanelController::class, 'decideSuggestion']);
    Route::get('/profile', [PanelController::class, 'profile'])->name('profile');
    Route::post('/language', [Phase2Controller::class, 'setLanguage']);
    Route::post('/leads/{lead}/assign', [Phase2Controller::class, 'assignLead']);
    Route::get('/templates', [Phase4Controller::class, 'templates'])->name('templates');
    Route::get('/ab-tests', [Phase4Controller::class, 'abTests'])->name('ab-tests');
});

// Owner + superadmin only (money + connections + rules + staff)
Route::middleware(['auth', 'role:owner,superadmin'])->group(function () {
    Route::post('/automation/rules', [PanelController::class, 'storeRule']);
    Route::post('/automation/rules/{rule}/toggle', [PanelController::class, 'toggleRule']);
    Route::get('/meta-connect', [PanelController::class, 'metaConnect'])->name('meta-connect');
    Route::post('/meta-connect', [PanelController::class, 'saveMetaConnect']);
    Route::get('/billing', [PanelController::class, 'billing'])->name('billing');
    Route::post('/billing/pay', [PanelController::class, 'pay']);
    Route::post('/profile', [PanelController::class, 'updateProfile']);
    Route::post('/profile/staff', [PanelController::class, 'addStaff']);
    Route::get('/meta-connect/oauth/start', [Phase2Controller::class, 'oauthStart']);
    Route::get('/meta-connect/oauth/callback', [Phase2Controller::class, 'oauthCallback']);
    Route::post('/meta-connect/assets', [Phase2Controller::class, 'selectMetaAssets']);
    Route::post('/meta-connect/disconnect', [Phase2Controller::class, 'disconnectMeta']);
    Route::post('/meta-connect/sync', [Phase2Controller::class, 'syncNow']);
    Route::get('/whatsapp-settings', [Phase2Controller::class, 'whatsappSettings'])->name('whatsapp-settings');
    Route::post('/whatsapp-settings', [Phase2Controller::class, 'saveWhatsappSettings']);
    Route::post('/whatsapp-settings/test', [Phase2Controller::class, 'testWhatsapp']);
    Route::post('/billing/order', [Phase2Controller::class, 'createRazorpayOrder']);
    Route::post('/billing/verify', [Phase2Controller::class, 'verifyRazorpay']);
    Route::post('/billing/profile', [Phase2Controller::class, 'updateBillingProfile']);
    Route::get('/billing/invoice/{payment}', [Phase2Controller::class, 'invoice']);
    Route::post('/automation/settings', [Phase3Controller::class, 'settings']);
    Route::post('/automation/rules/{rule}/auto-apply', [Phase3Controller::class, 'toggleAutoApply']);
    Route::post('/automation/weekly-report', [Phase3Controller::class, 'weeklyReport']);
    Route::post('/automation/followups', [Phase3Controller::class, 'followups']);
    Route::post('/templates', [Phase4Controller::class, 'storeTemplate']);
    Route::post('/ab-tests', [Phase4Controller::class, 'storeAbTest']);
    Route::post('/ab-tests/{test}/evaluate', [Phase4Controller::class, 'evaluateAbTest']);
});

// Superadmin
Route::middleware(['auth', 'role:superadmin'])->group(function () {
    Route::get('/admin', [PanelController::class, 'admin'])->name('admin');
    Route::post('/admin/act-as/{business}', [PanelController::class, 'actAsBusiness']);
    Route::get('/admin/app-review', [Phase2Controller::class, 'appReview'])->name('admin.app-review');
    Route::post('/admin/app-review', [Phase2Controller::class, 'saveAppReview']);
    Route::post('/admin/resellers', [Phase5Controller::class, 'storeReseller']);
    Route::post('/admin/resellers/assign', [Phase5Controller::class, 'assignBusiness']);
    Route::post('/admin/resellers/payout', [Phase5Controller::class, 'payout']);
    Route::get('/admin/audit', [Phase6Controller::class, 'audit'])->name('admin.audit');
});
