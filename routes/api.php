<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\CampaignApiController;
use App\Http\Controllers\Api\DisasterApiController;
use App\Http\Controllers\Api\DonationApiController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthApiController::class, 'login'])->name('api.login');

Route::get('/campaigns', [CampaignApiController::class, 'index'])->name('api.campaigns.index');
Route::get('/campaigns/{id}', [CampaignApiController::class, 'show'])
    ->whereNumber('id')
    ->name('api.campaigns.show');

Route::get('/disasters', [DisasterApiController::class, 'index'])->name('api.disasters.index');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthApiController::class, 'logout'])->name('api.logout');
    Route::get('/user', [AuthApiController::class, 'user'])->name('api.user');

    Route::middleware('admin')->group(function (): void {
        Route::post('/campaigns', [CampaignApiController::class, 'store'])->name('api.campaigns.store');
        Route::put('/campaigns/{id}', [CampaignApiController::class, 'update'])
            ->whereNumber('id')
            ->name('api.campaigns.update');
        Route::delete('/campaigns/{id}', [CampaignApiController::class, 'destroy'])
            ->whereNumber('id')
            ->name('api.campaigns.destroy');

        Route::get('/admin/donations', [DonationApiController::class, 'index'])->name('api.admin.donations.index');
    });
});
