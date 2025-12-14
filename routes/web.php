<?php

use App\Http\Controllers\PDFController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {

    return view('welcome');
});

Route::get('/pdf', [PDFController::class, 'generatePDF']);
Route::get('/generate-pdf', [PDFController::class, 'dynamic_form']);
Route::post('/submit-form', [PDFController::class, 'generateFormPDF']);
