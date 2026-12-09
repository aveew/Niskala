<?php

use App\Http\Controllers\Admin\CampaignController as AdminCampaignController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DisasterController as AdminDisasterController;
use App\Http\Controllers\Admin\DonationController as AdminDonationController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\DisasterEventController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MidtransWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/bencana', DisasterEventController::class)->name('disasters.index');

Route::get('/campaign', [CampaignController::class, 'index'])->name('campaigns.index');
Route::get('/campaign/{campaign:slug}', [CampaignController::class, 'show'])->name('campaigns.show');

Route::post('/donate', [DonationController::class, 'store'])->name('donations.store');
Route::get('/donasi/bukti/{receipt_token}', [DonationController::class, 'receipt'])->name('donation.receipt');

Route::post('/midtrans/webhook', MidtransWebhookController::class)->name('midtrans.webhook');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');

    Route::middleware(['auth', 'admin'])->group(function (): void {
        Route::redirect('/', '/admin/dashboard');
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/campaigns', [AdminCampaignController::class, 'index'])->name('campaigns.index');
        Route::get('/campaigns/create', [AdminCampaignController::class, 'create'])->name('campaigns.create');
        Route::post('/campaigns', [AdminCampaignController::class, 'store'])->name('campaigns.store');
        Route::get('/campaigns/{campaign}/edit', [AdminCampaignController::class, 'edit'])->name('campaigns.edit');
        Route::put('/campaigns/{campaign}', [AdminCampaignController::class, 'update'])->name('campaigns.update');
        Route::patch('/campaigns/{campaign}/status', [AdminCampaignController::class, 'updateStatus'])->name('campaigns.status');
        Route::delete('/campaigns/{campaign}', [AdminCampaignController::class, 'destroy'])->name('campaigns.destroy');

        Route::get('/disasters', [AdminDisasterController::class, 'index'])->name('disasters.index');
        Route::post('/disasters/sync', [AdminDisasterController::class, 'sync'])->name('disasters.sync');
        Route::get('/disasters/create', [AdminDisasterController::class, 'create'])->name('disasters.create');
        Route::post('/disasters', [AdminDisasterController::class, 'store'])->name('disasters.store');
        Route::delete('/disasters/{disasterEvent}', [AdminDisasterController::class, 'destroy'])->name('disasters.destroy');

        Route::get('/donations', [AdminDonationController::class, 'index'])->name('donations.index');
        Route::patch('/donations/{donation}/mark-paid', [AdminDonationController::class, 'markAsPaid'])->name('donations.mark-paid');

        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [AdminReportController::class, 'exportExcel'])->name('reports.export');
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
    });
});
