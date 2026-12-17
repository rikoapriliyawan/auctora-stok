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

require __DIR__.'/katalog.php';

require __DIR__.'/checkout.php';
