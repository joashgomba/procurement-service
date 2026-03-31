<?php

use App\Http\Controllers\Auth\ConsumePayloadController;
use Illuminate\Support\Facades\Route;

Route::get('/auth/consume', ConsumePayloadController::class)->name('auth.consume');

// Dev convenience: load payload from env and redirect to /
/*
Route::get('/dev/login', function () {
    $payload = env('PROCUREMENT_DEV_AUTH_PAYLOAD');
    return redirect()->route('auth.consume', ['payload' => $payload]);
})->name('dev.login');
*/


Route::get('/dev/login', [\App\Http\Controllers\DevAuthController::class, 'login']);
Route::view('/{any?}', 'app')->where('any', '.*');

Route::middleware(['web', 'tenant.context'])->get('/{any}', function () {
    return view('app');
})->where('any', '.*');
