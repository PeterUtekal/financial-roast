<?php

use App\Http\Controllers\RoastController;
use Illuminate\Support\Facades\Route;

Route::get('/', [RoastController::class, 'index'])->name('home');
Route::post('/roast', [RoastController::class, 'roast'])->name('roast');
