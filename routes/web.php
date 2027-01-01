<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\FeatureController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PeopleController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\WebsiteController;
use Illuminate\Support\Facades\Route;

Route::get('sign-in', [AuthController::class, 'show'])->name('login');
Route::post('sign-in', [AuthController::class, 'login'])->middleware('throttle:20,1');

Route::middleware(['auth', 'can.do'])->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('history', [HomeController::class, 'history'])->name('history');
    Route::get('features', [FeatureController::class, 'index'])->name('features');
    Route::get('reports', [ReportController::class, 'index'])->name('reports');
    Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::post('sign-out', [AuthController::class, 'logout'])->name('logout');
    Route::get('password', [AuthController::class, 'password'])->name('password');
    Route::post('password', [AuthController::class, 'savePassword']);

    Route::middleware('can.do:switch')->group(function () {
        Route::post('features/switch', [FeatureController::class, 'switch'])->name('features.switch');
    });

    Route::middleware('can.do:site')->prefix('website')->name('website')->controller(WebsiteController::class)->where(['type' => '[a-z][a-z-]*', 'id' => '[\w-]+'])->group(function () {
        Route::get('/', 'index');
        Route::middleware('can.do:own')->group(function () {
            Route::get('connection', 'connection')->name('.connection');
            Route::post('connection', 'connect')->name('.connect')->middleware('throttle:20,1');
            Route::delete('connection', 'disconnect')->name('.disconnect');
            Route::get('settings', 'settings')->name('.settings');
            Route::post('settings', 'saveSettings')->name('.settings.save');
            Route::delete('enquiries/{id}', 'deleteEnquiry')->name('.enquiry.delete');
            Route::delete('content/{type}/{id}', 'destroy')->name('.destroy');
        });
        Route::get('enquiries', 'enquiries')->name('.enquiries');
        Route::get('enquiries/{id}', 'enquiry')->name('.enquiry');
        Route::post('enquiries/{id}', 'saveEnquiry')->name('.enquiry.save');
        Route::get('content/{type}', 'type')->name('.type');
        Route::get('content/{type}/new', 'create')->name('.create');
        Route::post('content/{type}', 'save')->name('.store');
        Route::get('content/{type}/{id}', 'edit')->name('.edit');
        Route::post('content/{type}/{id}', 'save')->name('.save');
        Route::post('content/{type}/{id}/switch', 'switch')->name('.switch');
    });

    Route::middleware('can.do:money')->controller(BillingController::class)->group(function () {
        Route::get('billing', 'index')->name('billing');
        Route::get('billing/export', 'export')->name('billing.export');
        Route::get('billing/payments', 'payments')->name('billing.payments');
        Route::get('billing/payments/export', 'exportPayments')->name('billing.payments.export');
        Route::get('billing/payments/{payment}', 'receipt')->name('billing.receipt')->whereNumber('payment');
        Route::get('schools/{school}/billing', 'school')->name('school.billing');
        Route::get('schools/{school}/billing/statement', 'statement')->name('school.statement');

        Route::middleware('can.do:own')->group(function () {
            Route::post('schools/{school}/billing/prices', 'savePrice')->name('school.price');
            Route::delete('schools/{school}/billing/prices/{price}', 'deletePrice')->name('school.price.delete')->scopeBindings();
            Route::get('schools/{school}/billing/terms/{term}', 'term')->name('school.term')->scopeBindings();
            Route::put('schools/{school}/billing/terms/{term}', 'saveTerm')->name('school.term.save')->scopeBindings();
            Route::delete('schools/{school}/billing/terms/{term}', 'deleteTerm')->name('school.term.delete')->scopeBindings();
            Route::get('schools/{school}/billing/confirm', 'confirm')->name('school.confirm');
            Route::post('schools/{school}/billing/confirm', 'saveConfirm')->name('school.confirm.save');
            Route::post('schools/{school}/billing/terms/{term}/unconfirm', 'unconfirm')->name('school.unconfirm')->scopeBindings();
            Route::get('schools/{school}/billing/payments/new', 'newPayment')->name('school.payment');
            Route::post('schools/{school}/billing/payments', 'savePayment')->name('school.payment.save');
            Route::post('billing/payments/{payment}/cancel', 'cancel')->name('billing.cancel');
        });
    });

    Route::middleware('can.do:own')->group(function () {
        Route::get('schools/new', [SchoolController::class, 'create'])->name('school.create');
        Route::post('schools', [SchoolController::class, 'store'])->name('school.store');
        Route::get('schools/{school}/settings', [SchoolController::class, 'settings'])->name('school.settings');
        Route::put('schools/{school}', [SchoolController::class, 'update'])->name('school.update');
        Route::put('schools/{school}/website', [SchoolController::class, 'website'])->name('school.website');
        Route::post('schools/{school}/connect', [SchoolController::class, 'reconnect'])->name('school.reconnect');
        Route::delete('schools/{school}', [SchoolController::class, 'destroy'])->name('school.destroy');

        Route::post('schools/{school}/access', [SchoolController::class, 'access'])->name('school.access');

        Route::get('people', [PeopleController::class, 'index'])->name('people');
        Route::get('people/new', [PeopleController::class, 'create'])->name('people.create');
        Route::post('people', [PeopleController::class, 'store'])->name('people.store');
        Route::get('people/{person}', [PeopleController::class, 'edit'])->name('people.edit');
        Route::put('people/{person}', [PeopleController::class, 'update'])->name('people.update');
    });

    Route::get('schools/{school}', [SchoolController::class, 'show'])->name('school');
    Route::get('schools/{school}/features', [SchoolController::class, 'features'])->name('school.features');
    Route::get('schools/{school}/health', [SchoolController::class, 'health'])->name('school.health');
    Route::get('schools/{school}/history', [SchoolController::class, 'history'])->name('school.history');
    Route::post('schools/{school}/check', [SchoolController::class, 'check'])->name('school.check')->middleware('throttle:120,1');
});
