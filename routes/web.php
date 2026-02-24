<?php

use App\Http\Controllers\Webhook\FonnteController;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], '/webhook/fonnte', [FonnteController::class, 'handle']);

Route::get('/', function () {
    return view('welcome');
});

// Route for certificate preview (for development/testing)
Route::get('/certificate/preview', function () {
    return view('certificates.template', [
        'employeeName' => 'John Doe',
        'moduleTitle' => 'Dasar-Dasar Chatbot Training',
        'score' => 95,
        'completionDate' => '2026-02-14',
    ]);
});
