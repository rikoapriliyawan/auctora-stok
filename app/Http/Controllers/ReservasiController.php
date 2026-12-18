<?php

namespace App\Http\Controllers;

use App\Models\VarianProduk;
use App\Support\Problem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ReservasiController extends Controller
{
    public function reservasi(Request $request): JsonResponse
    {
        if ($tolak = $this->tolak($request)) {
            return $tolak;
        }
        $gabung = $this->baca($request);
        if ($gabung instanceof JsonResponse) {
            return $gabung;
        }

        return DB::transaction(function () use ($request, $gabung) {
            $varian = VarianProduk::with('produk')
                ->whereIn('id', array_keys($gabung))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($gabung as $id => $qty) {
                $v = $varian->get($id);
                if (! $v || ! $v->produk || ! $v->produk->aktif) {
                    return Problem::tidakDitemukan($request, 'Varian tidak ditemukan', "Varian {$id} tidak tersedia.");
                }
                if ($v->stok < $qty) {
                    return Problem::konflik($request, 'stok-tidak-cukup', 'Stok tidak mencukupi',
                        "Stok {$v->produk->nama} ({$v->ukuran}/{$v->warna}) tersisa {$v->stok}.");
                }
            }

            $items = [];
            foreach ($gabung as $id => $qty) {
                $v = $varian->get($id);
                $v->decrement('stok', $qty);
                $items[] = [
                    'varian_id' => $v->id,
                    'produk_id' => $v->produk_id,
                    'nama' => $v->produk->nama,
                    'ukuran' => $v->ukuran,
                    'warna' => $v->warna,
                    'harga' => (int) ($v->produk->harga_diskon ?? $v->produk->harga),
                    'berat_gram' => (int) $v->produk->berat_gram,
                    'qty' => (int) $qty,
                ];
            }

            return response()->json(['data' => ['items' => $items]]);
        });
    }

    public function rilis(Request $request): JsonResponse
    {
        if ($tolak = $this->tolak($request)) {
            return $tolak;
        }
        $gabung = $this->baca($request);
        if ($gabung instanceof JsonResponse) {
            return $gabung;
        }

        DB::transaction(function () use ($gabung) {
            foreach ($gabung as $id => $qty) {
                VarianProduk::whereKey($id)->increment('stok', $qty);
            }
        });

        return response()->json(['data' => ['dirilis' => count($gabung)]]);
    }

    private function tolak(Request $request): ?JsonResponse
    {
        $kunci = (string) config('toko.service_key');
        $kirim = (string) $request->header('X-Service-Key', '');

        if ($kunci === '' || ! hash_equals($kunci, $kirim)) {
            return Problem::buat($request, 'tidak-berwenang', 'Tidak berwenang', 401, 'Kunci layanan tidak valid.');
        }

        return null;
    }

    private function baca(Request $request): array|JsonResponse
    {
        $v = Validator::make($request->all(), [
            'items' => 'required|array|min:1|max:50',
            'items.*.varian_id' => 'required|uuid',
            'items.*.qty' => 'required|integer|min:1|max:99',
        ]);
        if ($v->fails()) {
            return Problem::validasi($request, new ValidationException($v));
        }

        $gabung = [];
        foreach ($request->input('items') as $it) {
            $gabung[$it['varian_id']] = ($gabung[$it['varian_id']] ?? 0) + (int) $it['qty'];
        }

        return $gabung;
    }
}
