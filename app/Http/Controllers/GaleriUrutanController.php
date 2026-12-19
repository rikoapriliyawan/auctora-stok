<?php

namespace App\Http\Controllers;

use App\Models\GambarProduk;
use App\Support\Problem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GaleriUrutanController extends Controller
{
    public function pindah(Request $request, string $id, string $gid): JsonResponse
    {
        $v = Validator::make($request->all(), ['arah' => 'required|in:awal,naik,turun']);
        if ($v->fails()) {
            return Problem::validasi($request, new ValidationException($v));
        }

        if (! Str::isUuid($id) || ! Str::isUuid($gid)) {
            return Problem::tidakDitemukan($request, 'Foto tidak ditemukan', 'Foto dengan ID tersebut tidak ada.');
        }

        $arr = GambarProduk::where('produk_id', $id)->orderBy('urutan')->orderBy('created_at')->get()->values()->all();
        $i = null;
        foreach ($arr as $k => $g) {
            if ($g->id === $gid) {
                $i = $k;
            }
        }
        if ($i === null) {
            return Problem::tidakDitemukan($request, 'Foto tidak ditemukan', 'Foto dengan ID tersebut tidak ada.');
        }

        $arah = $request->input('arah');
        if ($arah === 'awal') {
            $g = $arr[$i];
            array_splice($arr, $i, 1);
            array_unshift($arr, $g);
        } elseif ($arah === 'naik' && $i > 0) {
            [$arr[$i - 1], $arr[$i]] = [$arr[$i], $arr[$i - 1]];
        } elseif ($arah === 'turun' && $i < count($arr) - 1) {
            [$arr[$i + 1], $arr[$i]] = [$arr[$i], $arr[$i + 1]];
        }

        foreach ($arr as $n => $g) {
            $g->update(['urutan' => $n + 1]);
        }

        $daftar = GambarProduk::where('produk_id', $id)->orderBy('urutan')->get()
            ->map(fn ($g) => ['id' => $g->id, 'url' => $g->url, 'warna' => $g->warna])->values()->all();

        return response()->json(['data' => ['galeri' => $daftar]]);
    }
}
