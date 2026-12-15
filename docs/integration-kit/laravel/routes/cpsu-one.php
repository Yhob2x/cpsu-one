<?php

use App\Http\Controllers\CpsuOneSsoController;
use Illuminate\Support\Facades\Route;

// CPSU ONE sign-in. Loaded from routes/web.php: require __DIR__.'/cpsu-one.php';
Route::get('sso/cpsu-one', CpsuOneSsoController::class)
    ->middleware('throttle:20,1')
    ->name('cpsu-one-sso');
