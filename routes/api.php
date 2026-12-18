<?php

use App\Http\Controllers\BarangController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::middleware('jwt:operator,pemilik')->group(function () {
        Route::get('/barang', [BarangController::class, 'index']);
        Route::get('/barang/{id}', [BarangController::class, 'show'])->whereUuid('id');
    });

    Route::middleware('jwt:pemilik')->group(function () {
        Route::patch('/barang/{id}/stok', [BarangController::class, 'ubahStok'])->whereUuid('id');
    });
});

// Katalog publik (pembeli anonim, tanpa JWT)
\Illuminate\Support\Facades\Route::prefix('v1/katalog')->group(function () {
    \Illuminate\Support\Facades\Route::get('kategori', [\App\Http\Controllers\KatalogController::class, 'kategori']);
    \Illuminate\Support\Facades\Route::get('produk', [\App\Http\Controllers\KatalogController::class, 'index']);
    \Illuminate\Support\Facades\Route::get('produk/{id}', [\App\Http\Controllers\KatalogController::class, 'show']);
});

// Endpoint internal antarlayanan (dilindungi X-Service-Key)
\Illuminate\Support\Facades\Route::prefix('v1/internal')->group(function () {
    \Illuminate\Support\Facades\Route::post('reservasi', [\App\Http\Controllers\ReservasiController::class, 'reservasi']);
    \Illuminate\Support\Facades\Route::post('rilis', [\App\Http\Controllers\ReservasiController::class, 'rilis']);
});
