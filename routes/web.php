<?php

use App\Http\Controllers\Webhook\FonnteController;
use Illuminate\Support\Facades\Route;

Route::post('/webhook/fonnte', [FonnteController::class, 'handle']);

Route::get('/', function () {
    return view('welcome');
});
