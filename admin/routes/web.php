<?php

use App\Http\Controllers\AdAnalyticsController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\CatalogController;
use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

Route::redirect('/', '/admin');

Route::middleware('guest')->group(function () {
    Route::view('/admin/login', 'admin.login')->name('login');
    Route::post('/admin/login', function (Request $request) {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }

        $request->session()->regenerate();

        return redirect()->intended('/admin');
    })->middleware('throttle:8,1');
});

Route::prefix('admin')->middleware('auth')->group(function () {
    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');

    Route::get('/', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::get('/analytics', [AdAnalyticsController::class, 'index'])->name('analytics.index');
    Route::post('/analytics/leads', [AdAnalyticsController::class, 'saveLead'])->name('analytics.leads.store');
    Route::put('/analytics/leads/{lead}', [AdAnalyticsController::class, 'updateLead'])->whereNumber('lead')->name('analytics.leads.update');
    Route::post('/analytics/costs', [AdAnalyticsController::class, 'saveCost'])->name('analytics.costs.store');
    Route::get('/campaigns/create', [CampaignController::class, 'create'])->name('campaigns.create');
    Route::post('/campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::get('/campaigns/{campaign}', [CampaignController::class, 'edit'])->name('campaigns.edit');
    Route::put('/campaigns/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
    Route::post('/campaigns/{campaign}/duplicate', [CampaignController::class, 'duplicate'])->name('campaigns.duplicate');
    Route::post('/campaigns/{campaign}/publish', [CampaignController::class, 'publish'])->name('campaigns.publish');
    Route::post('/campaigns/{campaign}/disable', [CampaignController::class, 'disable'])->name('campaigns.disable');
    Route::get('/campaigns/{campaign}/preview', [CampaignController::class, 'preview'])->name('campaigns.preview');
    Route::get('/products', [CatalogController::class, 'index'])->name('products.index');
    Route::post('/products', [CatalogController::class, 'store'])->name('products.store');
    Route::get('/products/{product}', [CatalogController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [CatalogController::class, 'update'])->name('products.update');
    Route::get('/settings', [CatalogController::class, 'settings'])->name('settings.edit');
    Route::put('/settings', [CatalogController::class, 'saveSettings'])->name('settings.update');
});

Route::post('/api/v1/landing-events', [AdAnalyticsController::class, 'track']);

Route::get('/api/v1/landing/{slug}', function (string $slug) {
    $campaign = Campaign::where('slug', $slug)->where('active', true)->firstOrFail();
    abort_if($campaign->published === null, 404);

    return response()->json($campaign->published)->header('Cache-Control', 'no-store');
})->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*');
