<?php
use App\Http\Controllers\KatalogController as K;
use Illuminate\Support\Facades\Route;
Route::prefix('v1')->group(function(){
 Route::middleware('throttle:120,1')->group(function(){Route::get('katalog',[K::class,'index']);Route::get('katalog/kategori',[K::class,'kategori']);Route::get('katalog/konten',[K::class,'konten']);});
 Route::prefix('admin/katalog')->middleware('jwt:pemilik')->group(function(){Route::get('/',[K::class,'admin']);Route::post('kategori',[K::class,'simpanKategori']);Route::post('produk',[K::class,'simpanProduk']);Route::patch('produk/{id}',[K::class,'simpanProduk'])->whereUuid('id');Route::delete('produk/{id}',[K::class,'hapusProduk'])->whereUuid('id');Route::post('produk/{id}/varian',[K::class,'simpanVarian'])->whereUuid('id');Route::post('konten',[K::class,'simpanKonten']);});
});
