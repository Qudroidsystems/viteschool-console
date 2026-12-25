<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FeatureController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PeopleController;
use App\Http\Controllers\SchoolController;
use Illuminate\Support\Facades\Route;

Route::get('sign-in', [AuthController::class, 'show'])->name('login');
Route::post('sign-in', [AuthController::class, 'login'])->middleware('throttle:20,1');

Route::middleware(['auth', 'can.do'])->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('history', [HomeController::class, 'history'])->name('history');
    Route::get('features', [FeatureController::class, 'index'])->name('features');
    Route::post('sign-out', [AuthController::class, 'logout'])->name('logout');
    Route::get('password', [AuthController::class, 'password'])->name('password');
    Route::post('password', [AuthController::class, 'savePassword']);

    Route::middleware('can.do:switch')->group(function () {
        Route::post('features/switch', [FeatureController::class, 'switch'])->name('features.switch');
    });

    Route::middleware('can.do:own')->group(function () {
        Route::get('schools/new', [SchoolController::class, 'create'])->name('school.create');
        Route::post('schools', [SchoolController::class, 'store'])->name('school.store');
        Route::get('schools/{school}/settings', [SchoolController::class, 'settings'])->name('school.settings');
        Route::put('schools/{school}', [SchoolController::class, 'update'])->name('school.update');
        Route::post('schools/{school}/connect', [SchoolController::class, 'reconnect'])->name('school.reconnect');
        Route::delete('schools/{school}', [SchoolController::class, 'destroy'])->name('school.destroy');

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
