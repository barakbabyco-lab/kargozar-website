<?php

use App\Http\Controllers\ServiceSeoController;
use App\Http\Controllers\StaffPortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/accounting/login', 'accounting.login')->name('accounting.login');
Route::view('/accounting', 'accounting.workspace-v2')->name('accounting.app');
Route::view('/payroll', 'payroll.workspace')->name('payroll.app');
Route::view('/crm', 'crm.workspace')->name('crm.app');
Route::view('/contracts', 'contracts.workspace')->name('contracts.app');
Route::view('/pos', 'pos.workspace')->name('pos.app');
Route::view('/products', 'products.workspace')->name('products.app');
Route::view('/accounting/legacy', 'accounting.app')->name('accounting.legacy');
Route::view('/accounting/workspace-v2-preview', 'accounting.workspace-v2')->name('accounting.workspace-v2.preview');
Route::view('/accounting/design-preview', 'accounting.workspace-home-design')->name('accounting.design-preview');

Route::get('/sitemap.xml', [ServiceSeoController::class, 'sitemap'])->name('seo.sitemap');

Route::redirect('/service-categories/trade-food-hospitality', '/service-categories/trade-production-general', 301);
Route::redirect('/service-categories/trade-retail-distribution', '/service-categories/trade-art-products', 301);
Route::redirect('/service-categories/trade-production-workshops', '/service-categories/trade-handicrafts', 301);
Route::redirect('/service-categories/trade-technical-repair', '/service-categories/trade-services', 301);
Route::redirect('/service-categories/trade-personal-services', '/service-categories/trade-distribution', 301);
Route::redirect('/service-categories/trade-transport-logistics', '/service-categories/trade-retail', 301);

Route::get('/service-categories/{slug}', [ServiceSeoController::class, 'category'])->name('seo.category');
Route::get('/services/{slug}', [ServiceSeoController::class, 'service'])->name('seo.service');

Route::get('/staff/portal/login', [StaffPortalController::class, 'loginForm'])->name('staff.portal.login');
Route::post('/staff/portal/login', [StaffPortalController::class, 'authenticate'])->middleware('throttle:10,1')->name('staff.portal.authenticate');

Route::middleware(['auth:staff', 'staff.role:admin,supervisor,expert,support'])
    ->prefix('staff/portal')
    ->name('staff.portal.')
    ->group(function (): void {
        Route::get('/', [StaffPortalController::class, 'index'])->name('index');
        Route::get('/conversations/{conversationId}', [StaffPortalController::class, 'show'])->name('show');
        Route::get('/conversations/{conversationId}/messages', [StaffPortalController::class, 'messages'])->name('messages');
        Route::post('/conversations/{conversationId}/reply', [StaffPortalController::class, 'reply'])->name('reply');
        Route::patch('/conversations/{conversationId}/status', [StaffPortalController::class, 'updateStatus'])->name('status');
        Route::post('/logout', [StaffPortalController::class, 'logout'])->name('logout');
    });
