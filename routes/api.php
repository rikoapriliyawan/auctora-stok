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

// Gambar katalog (publik) dan admin katalog (pemilik)
\Illuminate\Support\Facades\Route::get('v1/katalog/gambar/{nama}', [\App\Http\Controllers\AdminKatalogController::class, 'gambar'])->where('nama', '[A-Za-z0-9._-]+');
\Illuminate\Support\Facades\Route::middleware('jwt:pemilik')->prefix('v1/admin')->group(function () {
    $c = \App\Http\Controllers\AdminKatalogController::class;
    \Illuminate\Support\Facades\Route::get('kategori', [$c, 'kategoriDaftar']);
    \Illuminate\Support\Facades\Route::post('kategori', [$c, 'kategoriBuat']);
    \Illuminate\Support\Facades\Route::post('kategori/{id}', [$c, 'kategoriUbah']);
    \Illuminate\Support\Facades\Route::delete('kategori/{id}', [$c, 'kategoriHapus']);
    \Illuminate\Support\Facades\Route::get('produk', [$c, 'produkDaftar']);
    \Illuminate\Support\Facades\Route::get('produk/{id}', [$c, 'produkDetail']);
    \Illuminate\Support\Facades\Route::post('produk', [$c, 'produkBuat']);
    \Illuminate\Support\Facades\Route::post('produk/{id}', [$c, 'produkUbah']);
    \Illuminate\Support\Facades\Route::delete('produk/{id}', [$c, 'produkHapus']);
});

// Halaman toko: publik dan admin (pemilik)
\Illuminate\Support\Facades\Route::get('v1/katalog/halaman/{slug}', [\App\Http\Controllers\HalamanTokoController::class, 'tampil'])->whereIn('slug', ['tentang-kami', 'cara-belanja']);
\Illuminate\Support\Facades\Route::middleware('jwt:pemilik')->prefix('v1/admin')->group(function () {
    $c = \App\Http\Controllers\HalamanTokoController::class;
    \Illuminate\Support\Facades\Route::get('halaman/{slug}', [$c, 'tampil'])->whereIn('slug', ['tentang-kami', 'cara-belanja']);
    \Illuminate\Support\Facades\Route::post('halaman/{slug}', [$c, 'simpan'])->whereIn('slug', ['tentang-kami', 'cara-belanja']);
});

// Galeri foto produk (pemilik)
\Illuminate\Support\Facades\Route::middleware('jwt:pemilik')->prefix('v1/admin')->group(function () {
    $c = \App\Http\Controllers\GaleriProdukController::class;
    \Illuminate\Support\Facades\Route::post('produk/{id}/galeri', [$c, 'simpan']);
    \Illuminate\Support\Facades\Route::delete('produk/{id}/galeri/{gid}', [$c, 'hapus']);
});

// Urutan foto produk (pemilik)
\Illuminate\Support\Facades\Route::middleware('jwt:pemilik')->prefix('v1/admin')->group(function () {
    \Illuminate\Support\Facades\Route::post('produk/{id}/galeri/{gid}/pindah', [\App\Http\Controllers\GaleriUrutanController::class, 'pindah']);
});
