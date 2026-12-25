<?php

use App\Http\Controllers\Account\BillingController;
use App\Http\Controllers\Admin\BillingDocumentController;
use App\Http\Controllers\Admin\DuesController;
use App\Http\Controllers\Admin\MoneyReceiptController;
use App\Http\Controllers\Admin\OnlinePaymentController;
use App\Http\Controllers\Admin\RefundController;
use App\Http\Controllers\PayInvoiceController;
use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Support\Facades\Route;

/*
 * Quotations, invoices and money receipts: back office first, then the
 * customer's own pages.
 */
Route::middleware(['auth', 'verified', 'role:super-admin|admin|admission-consultant|visa-officer|crm-staff|content-editor|seo-manager|finance'])
    ->prefix('admin/billing')->name('admin.billing.')->whereNumber('document')
    ->group(function () {
        Route::middleware('can:billing.view')->group(function () {
            Route::get('/{type}', [BillingDocumentController::class, 'index'])->whereIn('type', ['quotations', 'invoices'])->name('index');
            Route::get('/documents/{document}', [BillingDocumentController::class, 'show'])->name('show');
            Route::get('/documents/{document}/pdf', [BillingDocumentController::class, 'pdf'])->name('pdf');
        });
        Route::middleware('can:billing.manage')->group(function () {
            Route::get('/{type}/create', [BillingDocumentController::class, 'create'])->whereIn('type', ['quotations', 'invoices'])->name('create');
            Route::post('/{type}', [BillingDocumentController::class, 'store'])->whereIn('type', ['quotations', 'invoices'])->name('store');
            Route::post('/{type}/quick', [BillingDocumentController::class, 'quick'])->whereIn('type', ['quotations', 'invoices'])->name('quick');
            Route::get('/documents/{document}/edit', [BillingDocumentController::class, 'edit'])->name('edit');
            Route::patch('/documents/{document}', [BillingDocumentController::class, 'update'])->name('update');
            Route::post('/documents/{document}/send', [BillingDocumentController::class, 'send'])->name('send');
            Route::post('/documents/{document}/accept', [BillingDocumentController::class, 'accept'])->name('accept');
            Route::post('/documents/{document}/convert', [BillingDocumentController::class, 'convert'])->name('convert');
            Route::post('/documents/{document}/issue', [BillingDocumentController::class, 'issue'])->name('issue');
            Route::post('/documents/{document}/email', [BillingDocumentController::class, 'email'])->middleware('throttle:20,1')->name('email');
        });
        Route::post('/documents/{document}/cancel', [BillingDocumentController::class, 'cancel'])->middleware('can:billing.cancel')->name('cancel');
    });

Route::middleware(['auth', 'verified', 'role:super-admin|admin|admission-consultant|visa-officer|crm-staff|content-editor|seo-manager|finance'])
    ->prefix('admin/payments')->name('admin.payments.money-receipt.')->whereNumber('payment')
    ->group(function () {
        Route::get('/{payment}/money-receipt', [MoneyReceiptController::class, 'show'])->middleware('can:payments.view')->name('show');
        Route::post('/{payment}/money-receipt', [MoneyReceiptController::class, 'store'])->middleware('can:payments.verify')->name('store');
    });

/*
 * Dues and refunds. Asking, approving and paying a refund are separate permissions.
 */
Route::middleware(['auth', 'verified', 'role:super-admin|admin|admission-consultant|visa-officer|crm-staff|content-editor|seo-manager|finance'])
    ->prefix('admin')->name('admin.')->whereNumber(['payment', 'refund'])
    ->group(function () {
        Route::middleware('can:billing.view')->group(function () {
            Route::get('/dues', [DuesController::class, 'index'])->name('dues.index');
            Route::get('/dues/export', [DuesController::class, 'export'])->name('dues.export');
        });
        Route::middleware('can:payments.view')->group(function () {
            Route::get('/refunds', [RefundController::class, 'index'])->name('refunds.index');
            Route::get('/refunds/{refund}', [RefundController::class, 'show'])->name('refunds.show');
            Route::get('/refunds/{refund}/proof', [RefundController::class, 'proof'])->name('refunds.proof');
        });
        Route::post('/payments/{payment}/refunds', [RefundController::class, 'store'])->middleware('can:refunds.request')->name('payments.refunds.store');
        Route::patch('/refunds/{refund}/review', [RefundController::class, 'review'])->middleware('can:refunds.approve')->name('refunds.review');
        Route::patch('/refunds/{refund}/pay', [RefundController::class, 'pay'])->middleware('can:refunds.pay')->name('refunds.pay');
    });

Route::middleware(['auth', 'verified'])
    ->prefix('my-bills')->name('billing.')->whereNumber(['document', 'payment'])
    ->group(function () {
        Route::get('/', [BillingController::class, 'index'])->name('index');
        Route::get('/{document}', [BillingController::class, 'show'])->name('show');
        Route::get('/{document}/pdf', [BillingController::class, 'pdf'])->name('pdf');
        Route::post('/{document}/accept', [BillingController::class, 'accept'])->middleware('throttle:10,1')->name('accept');
        Route::get('/{document}/receipts/{payment}', [BillingController::class, 'receipt'])->name('receipt');
    });

/*
 * Online payments: back office, then the signed pages a customer or guest pays on.
 */
Route::middleware(['auth', 'verified', 'role:super-admin|admin|admission-consultant|visa-officer|crm-staff|content-editor|seo-manager|finance'])
    ->prefix('admin')->name('admin.')->whereNumber(['payment', 'refund', 'document'])
    ->group(function () {
        Route::get('/online-payments', [OnlinePaymentController::class, 'index'])->middleware('can:payments.view')->name('online-payments.index');
        Route::post('/online-payments/{payment}/recheck', [OnlinePaymentController::class, 'recheck'])->middleware(['can:payments.view', 'throttle:20,1'])->name('online-payments.recheck');
        Route::post('/online-payments/{payment}/accept', [OnlinePaymentController::class, 'accept'])->middleware('can:payments.verify')->name('online-payments.accept');
        Route::patch('/billing/documents/{document}/part-payment', [OnlinePaymentController::class, 'partAmount'])->middleware('can:billing.manage')->name('billing.part-payment');
        Route::middleware('can:refunds.pay')->group(function () {
            Route::post('/refunds/{refund}/provider', [OnlinePaymentController::class, 'refund'])->name('refunds.provider.send');
            Route::post('/refunds/{refund}/provider/check', [OnlinePaymentController::class, 'checkRefund'])->middleware('throttle:20,1')->name('refunds.provider.check');
            Route::post('/refunds/{refund}/provider/release', [OnlinePaymentController::class, 'releaseRefund'])->name('refunds.provider.release');
        });
    });

// "lang" may be added to a signed link without breaking it.
Route::middleware([ValidateSignature::absolute('lang'), 'throttle:30,1'])->prefix('pay')->name('pay.')->group(function () {
    Route::get('/invoice/{document}', [PayInvoiceController::class, 'show'])->whereNumber('document')->name('show');
    Route::post('/invoice/{document}', [PayInvoiceController::class, 'start'])->whereNumber('document')->name('start');
    Route::get('/result/{reference}', [PayInvoiceController::class, 'result'])->where('reference', '[A-Z0-9]+')->name('result');
});
