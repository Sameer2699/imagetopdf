<?php

use App\Http\Controllers\ImageToPdfController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ImageToPdfController::class, 'index'])->name('home');
Route::post('/convert', [ImageToPdfController::class, 'convert'])
    ->middleware('throttle:20,1') // max 20 conversions per minute per IP
    ->name('convert');
