<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('portal/features', [PortalController::class, 'features'])->middleware('throttle:60,1');
