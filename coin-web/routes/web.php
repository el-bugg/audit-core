<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DeteksiController; // Panggil Controller Anda
use App\Http\Controllers\LeadershipController;

// Halaman Utama
Route::get('/', [DeteksiController::class, 'index']);

// Halaman Leadership Committee (diakses dari seksi Contact)
Route::get('/leadership', [LeadershipController::class, 'index'])->name('leadership.index');
Route::get('/leadership/{slug}', [LeadershipController::class, 'show'])->name('leadership.show');

// Jalur untuk memproses gambar (POST)
Route::post('/proses-analisa', [DeteksiController::class, 'prosesAnalisa'])->name('proses.analisa');