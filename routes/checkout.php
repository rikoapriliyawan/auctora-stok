<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AlokasiOnlineController;
Route::post('v1/internal/alokasi-online',[AlokasiOnlineController::class,'store']);
