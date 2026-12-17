<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AlokasiOnlineController;
Route::post('v1/internal/alokasi-online',[AlokasiOnlineController::class,'store']);

Route::post('v1/internal/alokasi-online/{id}/lepas',[\App\Http\Controllers\PelepasanOnlineController::class,'store'])->whereUuid('id');
