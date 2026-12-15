<?php

use App\Http\Controllers\ImageController;
use App\Http\Controllers\ImageToPdfController;
use App\Http\Controllers\OfficeController;
use App\Http\Controllers\PdfController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// Every tool is one page (GET, a view in resources/views/tools) and one action (POST).
$tools = [
    'image-to-pdf' => [ImageToPdfController::class, 'run'],
    'pdf-merge' => [PdfController::class, 'merge'],
    'pdf-compress' => [PdfController::class, 'compress'],
    'docx-to-pdf' => [OfficeController::class, 'wordToPdf'],
    'pdf-to-docx' => [OfficeController::class, 'pdfToWord'],
    'image-convert' => [ImageController::class, 'convert'],
    'image-resize' => [ImageController::class, 'resize'],
    'image-size' => [ImageController::class, 'size'],
];

foreach ($tools as $slug => $action) {
    Route::view("/$slug", "tools.$slug")->name("tools.$slug");

    Route::post("/$slug", $action)
        ->middleware('throttle:30,1') // at most 30 conversions a minute per visitor
        ->name("tools.$slug.run");
}
