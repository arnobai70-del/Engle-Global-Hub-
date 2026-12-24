<?php

use App\Http\Controllers\Admin\CustomerMessageController;
use App\Http\Controllers\MessagePreferenceController;
use Illuminate\Support\Facades\Route;

/*
 * SMS and WhatsApp updates: staff settings and log, then the customer's own choice.
 */
Route::middleware(['auth', 'verified', 'role:super-admin|admin|admission-consultant|visa-officer|crm-staff|content-editor|seo-manager|finance'])
    ->prefix('admin/messages')->name('admin.messages.')
    ->group(function () {
        Route::middleware('can:messages.view')->group(function () {
            Route::get('/', [CustomerMessageController::class, 'index'])->name('index');
            Route::get('/log', [CustomerMessageController::class, 'log'])->name('log');
        });
        Route::patch('/events/{event}', [CustomerMessageController::class, 'update'])->where('event', '[a-z_]+')->middleware('can:messages.manage')->name('update');
        // The permission depends on the record type and is checked in the controller.
        Route::post('/consent/{type}/{id}', [CustomerMessageController::class, 'consent'])->whereIn('type', array_keys(CustomerMessageController::CONSENT_RECORDS))->whereNumber('id')->name('consent');
    });

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/my-messages', [MessagePreferenceController::class, 'account'])->name('messages.account');
    Route::post('/my-messages', [MessagePreferenceController::class, 'updateAccount'])->middleware('throttle:20,1')->name('messages.account.update');
});

// Short address, because it is part of every SMS.
Route::middleware('throttle:20,1')->where(['token' => '[A-Za-z0-9]{10}'])->group(function () {
    Route::get('/m/{token}', [MessagePreferenceController::class, 'show'])->name('messages.preferences');
    Route::post('/m/{token}', [MessagePreferenceController::class, 'update'])->name('messages.preferences.update');
});
