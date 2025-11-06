<?php
// routes/web.php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SoilCalculatorController;

Route::get('/', [SoilCalculatorController::class, 'index'])->name('calculator.index');

// ajax / form post route that returns json results
Route::post('/calculate', [SoilCalculatorController::class, 'calculate'])->name('calculator.calculate');
