<?php

use App\Controllers\LeadProfilesController;
use App\Controllers\AuthenticationsController;
use App\Controllers\CampaignsController;
use App\Controllers\UsersController;
use Core\Router\Route;

// Authentication
Route::get('/login', [AuthenticationsController::class, 'new'])->name('users.login');
Route::post('/login', [AuthenticationsController::class, 'authenticate'])->name('users.authenticate');

Route::middleware('auth')->group(function () {
    // Home
    Route::get('/', [CampaignsController::class, 'index'])->name('root');

    // Create
    Route::get('/pages/campaign/new', [CampaignsController::class, 'new'])->name('campaigns.new');
    Route::post('/pages/campaign', [CampaignsController::class, 'create'])->name('campaigns.create');

    // Retrieve
    Route::get('/campaigns', [CampaignsController::class, 'index'])->name('campaigns.index');
    Route::get('/campaigns/page/{page}', [CampaignsController::class, 'index'])->name('campaigns.paginate');
    Route::get('/campaigns/{id}', [CampaignsController::class, 'show'])->name('campaigns.show');

    // Update
    Route::get('/campaigns/{id}/edit', [CampaignsController::class, 'edit'])->name('campaigns.edit');
    Route::put('/campaigns/{id}', [CampaignsController::class, 'update'])->name('campaigns.update');

    // Delete
    Route::delete('/campaigns/{id}', [CampaignsController::class, 'destroy'])->name('campaigns.destroy');

    // Pause
    Route::post('/campaigns/{id}/pause', [CampaignsController::class, 'pause'])->name('campaigns.pause');

    // Logout
    Route::get('/logout', [AuthenticationsController::class, 'destroy'])->name('users.logout');

    // Users
    Route::get('/users', [UsersController::class, 'index'])->name('users.index');

    // Lead Profile
    Route::post('/lead-profiles', [LeadProfilesController::class, 'create'])->name('lead_profiles.create');
    Route::delete('/lead-profiles/{id}', [LeadProfilesController::class, 'destroy'])->name('lead_profiles.destroy');

    Route::delete('/campaigns/{id}/lead-profiles/{lead_profile_id}', [CampaignsController::class, 'detachLeadProfile'])
        ->name('campaigns.detach_lead_profile');
});
