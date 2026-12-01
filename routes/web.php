<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\KandangController;

Route::get('/', [KandangController::class, 'index'])->name('kandang.index');
Route::post('/kandang/kontrol', [KandangController::class, 'kirimPerintah'])->name('kandang.kontrol');
Route::post('/kandang/jadwal', [KandangController::class, 'simpanJadwal'])->name('kandang.jadwal');
Route::post('/kandang/log-otomatis', [KandangController::class, 'simpanLogOtomatis'])->name('kandang.log');
