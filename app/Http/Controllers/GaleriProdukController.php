<?php

namespace App\Http\Controllers;

use App\Models\GambarProduk;
use App\Models\Produk;
use App\Support\Problem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GaleriProdukController extends Controller
{
    public function simpan(Request $request, string $id): JsonResponse
    {
        $p = Str::isUuid($id) ? Produk::with('varian')->find($id) : null;
        if (! $p) {
            return Problem::tidakDitemukan($request, 'Produk tidak ditemukan', 'Produk dengan ID tersebut tidak ada.');
        }

        $v = Validator::make($request->all(), [
            'gambar' => 'required|array|min:1|max:10',
            'gambar.*' => 'image|mimes:jpg,jpeg,png,webp|max:1900',
            'warna' => 'nullable|string|max:30',
        ]);
        if ($v->fails()) {
            return Problem::validasi($request, new ValidationException($v));
        }

        $warna = trim((string) $request->input('warna', ''));
        if ($warna !== '') {
            $cocok = $p->varian->first(fn ($x) => mb_strtolower($x->warna) === mb_strtolower($warna));
            if (! $cocok) {
                return Problem::validasi($request, ValidationException::withMessages(['warna' => ['Warna tidak ada pada varian produk ini. Simpan varian terlebih dahulu.']]));
            }
            $warna = $cocok->warna;
        }

        $urutan = (int) GambarProduk::where('produk_id', $p->id)->max('urutan');
        foreach ($request->file('gambar') as $f) {
            $nama = $f->hashName();
            $f->storeAs('katalog', $nama, 'local');
            GambarProduk::create(['produk_id' => $p->id, 'nama' => $nama, 'warna' => $warna !== '' ? $warna : null, 'urutan' => ++$urutan]);
        }

        return response()->json(['data' => ['galeri' => $this->daftar($p->id)]], 201);
    }

    public function hapus(Request $request, string $id, string $gid): JsonResponse
    {
        $g = (Str::isUuid($id) && Str::isUuid($gid)) ? GambarProduk::where('produk_id', $id)->find($gid) : null;
        if (! $g) {
            return Problem::tidakDitemukan($request, 'Foto tidak ditemukan', 'Foto dengan ID tersebut tidak ada.');
        }

        Storage::disk('local')->delete('katalog/'.$g->nama);
        $g->delete();

        return response()->json(['data' => ['galeri' => $this->daftar($id)]]);
    }

    private function daftar(string $produkId): array
    {
        return GambarProduk::where('produk_id', $produkId)->orderBy('urutan')->get()
            ->map(fn ($g) => ['id' => $g->id, 'url' => $g->url, 'warna' => $g->warna])->values()->all();
    }
}
