<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Produk;
use App\Support\Problem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class KatalogController extends Controller
{
    public function kategori(): JsonResponse
    {
        $data = Kategori::orderBy('nama')->get()
            ->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama, 'slug' => $k->slug, 'gambar' => $k->gambar_url])
            ->values()->all();

        return response()->json(['data' => $data]);
    }

    public function index(Request $request): JsonResponse
    {
        $q = Produk::with(['kategori', 'varian', 'galeri'])->where('aktif', true);

        if ($slug = $request->query('kategori')) {
            $q->whereHas('kategori', fn ($x) => $x->where('slug', $slug));
        }
        if ($cari = trim((string) $request->query('q', ''))) {
            $q->where('nama', 'ilike', '%'.$cari.'%');
        }

        $data = $q->orderBy('nama')->get()->map(fn ($p) => $this->bentuk($p))->values()->all();

        return response()->json(['data' => $data]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $p = Str::isUuid($id)
            ? Produk::with(['kategori', 'varian', 'galeri'])->where('aktif', true)->find($id)
            : null;

        if (! $p) {
            return Problem::tidakDitemukan($request, 'Produk tidak ditemukan', 'Produk dengan ID tersebut tidak ada atau tidak aktif.');
        }

        return response()->json(['data' => $this->bentuk($p)]);
    }

    private function bentuk(Produk $p): array
    {
        return [
            'id' => $p->id,
            'nama' => $p->nama,
            'deskripsi' => $p->deskripsi,
            'kategori' => $p->kategori
                ? ['id' => $p->kategori->id, 'nama' => $p->kategori->nama, 'slug' => $p->kategori->slug]
                : null,
            'harga' => (int) $p->harga,
            'harga_diskon' => $p->harga_diskon !== null ? (int) $p->harga_diskon : null,
            'harga_efektif' => (int) ($p->harga_diskon ?? $p->harga),
            'berat_gram' => (int) $p->berat_gram,
            'gambar' => $p->galeri->first()?->url ?? $p->gambar_url,
            'galeri' => $p->galeri->map(fn ($g) => ['id' => $g->id, 'url' => $g->url, 'warna' => $g->warna])->values()->all(),
            'varian' => $p->varian->sortBy([['ukuran', 'asc'], ['warna', 'asc']])->map(fn ($v) => [
                'id' => $v->id,
                'ukuran' => $v->ukuran,
                'warna' => $v->warna,
                'kode_warna' => $v->kode_warna,
                'stok' => (int) $v->stok,
            ])->values()->all(),
        ];
    }
}
