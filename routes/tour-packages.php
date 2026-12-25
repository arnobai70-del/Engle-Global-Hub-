<?php

use App\Http\Controllers\Admin\TourPackageController as AdminTourPackageController;
use App\Http\Controllers\TourPackageController;
use Illuminate\Support\Facades\Route;

/*
 * Tour packages made by staff. Separate from /tours, the live tour search.
 */
Route::prefix('tour-packages')->name('tour-packages.')->where(['slug' => '[a-z0-9-]+'])->group(function () {
    Route::get('/', [TourPackageController::class, 'index'])->name('index');
    Route::get('/{slug}', [TourPackageController::class, 'show'])->name('show');
    Route::post('/{slug}/enquiry', [TourPackageController::class, 'enquire'])->middleware('throttle:6,1')->name('enquire');
});

Route::middleware(['auth', 'verified', 'role:super-admin|admin|admission-consultant|visa-officer|crm-staff|content-editor|seo-manager|finance'])
    ->prefix('admin/tour-packages')->name('admin.tour-packages.')->whereNumber('tourPackage')
    ->group(function () {
        Route::middleware('can:tour-packages.view')->group(function () {
            Route::get('/', [AdminTourPackageController::class, 'index'])->name('index');
            Route::get('/{tourPackage}/preview', [AdminTourPackageController::class, 'preview'])->name('preview');
        });
        Route::middleware('can:tour-packages.manage')->group(function () {
            Route::get('/create', [AdminTourPackageController::class, 'create'])->name('create');
            Route::post('/', [AdminTourPackageController::class, 'store'])->name('store');
            Route::get('/{tourPackage}/edit', [AdminTourPackageController::class, 'edit'])->name('edit');
            Route::patch('/{tourPackage}', [AdminTourPackageController::class, 'update'])->name('update');
            Route::post('/{tourPackage}/duplicate', [AdminTourPackageController::class, 'duplicate'])->name('duplicate');
            Route::delete('/{tourPackage}', [AdminTourPackageController::class, 'destroy'])->name('destroy');
        });
    });
