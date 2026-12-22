<?php

use App\Http\Controllers\Admin\PropertyApprovalController;
use App\Http\Controllers\AgentController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\FavouriteController;
use App\Http\Controllers\MortgageCalculatorController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\SavedSearchController;
use App\Http\Controllers\ViewingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PropertyNest routes (sample)
|--------------------------------------------------------------------------
| Public browsing for listings, areas and agents; favourites, viewings,
| enquiries and saved searches sit behind auth; listing approvals are
| admin-only. Fictional sample — see README.md.
*/

// Public: listings grid, keyword/area search, filters, sorting, detail.
Route::get('/', [PropertyController::class, 'index'])->name('properties.index');
Route::get('areas', [PropertyController::class, 'areas'])->name('properties.areas');
Route::get('properties/{property:slug}', [PropertyController::class, 'show'])
    ->name('properties.show');

// Public: agent profiles + mortgage estimate.
Route::get('agents', [AgentController::class, 'index'])->name('agents.index');
Route::post('mortgage-calculator', [MortgageCalculatorController::class, 'calculate'])
    ->name('mortgage.calculate');

Route::middleware('auth')->group(function () {
    // Favourites.
    Route::get('favourites', [FavouriteController::class, 'index'])->name('favourites.index');
    Route::post('properties/{property}/favourite', [FavouriteController::class, 'toggle'])
        ->name('favourites.toggle');

    // Viewing bookings (future date/time validated in the controller).
    Route::get('viewings', [ViewingController::class, 'index'])->name('viewings.index');
    Route::post('viewings', [ViewingController::class, 'store'])->name('viewings.store');
    Route::delete('viewings/{viewing}', [ViewingController::class, 'destroy'])
        ->name('viewings.destroy');

    // Contact-agent enquiries + the sender's inbox.
    Route::get('enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
    Route::post('agents/{agent}/enquiries', [EnquiryController::class, 'store'])
        ->name('enquiries.store');

    // Saved searches (persisted filter sets, re-applied via query string).
    Route::get('saved-searches', [SavedSearchController::class, 'index'])
        ->name('saved-searches.index');
    Route::post('saved-searches', [SavedSearchController::class, 'store'])
        ->name('saved-searches.store');
    Route::delete('saved-searches/{savedSearch}', [SavedSearchController::class, 'destroy'])
        ->name('saved-searches.destroy');
});

// Admin: approve / reject pending listings, KPI dashboard.
Route::middleware(['auth', 'can:moderate-listings'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('approvals', [PropertyApprovalController::class, 'index'])
            ->name('approvals.index');
        Route::patch('properties/{property}/approve', [PropertyApprovalController::class, 'approve'])
            ->name('properties.approve');
        Route::patch('properties/{property}/reject', [PropertyApprovalController::class, 'reject'])
            ->name('properties.reject');
    });
