<?php

use App\Http\Controllers\PortalController;
use App\Http\Controllers\PublicSchoolController;
use Illuminate\Support\Facades\Route;

Route::get('portal/features', [PortalController::class, 'features'])->middleware('throttle:60,1');

// For the public website: no sign-in, so only what School::details() gives.
Route::get('public/schools', PublicSchoolController::class)->middleware('throttle:60,1');
