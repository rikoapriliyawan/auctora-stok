<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Produk;
use App\Support\Problem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminKatalogController extends Controller
{
    private const ATURAN_GAMBAR = 'nullable|image|mimes:jpg,jpeg,png,webp|max:1900';

    public function gambar(Request $request, string $nama)
    {
        if (str_contains($nama, '..') || ! Storage::disk('local')->exists('katalog/'.$nama)) {
            return Problem::tidakDitemukan($request, 'Gambar tidak ditemukan', 'Berkas gambar tidak ada.');
        }

        return Storage::disk('local')->response('katalog/'.$nama, null, ['Cache-Control' => 'public, max-age=86400']);
    }

    // ---------- Kategori ----------

    public function kategoriDaftar(): JsonResponse
    {
        $data = Kategori::withCount('produk')->orderBy('nama')->get()
            ->map(fn ($k) => $this->bentukKategori($k))->values()->all();

        return response()->json(['data' => $data]);
    }

    public function kategoriBuat(Request $request): JsonResponse
    {
        $d = $this->cek($request, ['nama' => 'required|string|max:80', 'gambar' => self::ATURAN_GAMBAR]);
        if ($d instanceof JsonResponse) {
            return $d;
        }

        $k = Kategori::create([
            'nama' => trim($d['nama']),
            'slug' => $this->slugUnik(trim($d['nama'])),
            'gambar' => $this->simpanGambar($request),
        ]);

        return response()->json(['data' => $this->bentukKategori($k->loadCount('produk'))], 201);
    }

    public function kategoriUbah(Request $request, string $id): JsonResponse
    {
        $k = $this->temukan(Kategori::class, $id);
        if (! $k) {
            return Problem::tidakDitemukan($request, 'Kategori tidak ditemukan', 'Kategori dengan ID tersebut tidak ada.');
        }
        $d = $this->cek($request, ['nama' => 'required|string|max:80', 'gambar' => self::ATURAN_GAMBAR, 'hapus_gambar' => 'nullable|boolean']);
        if ($d instanceof JsonResponse) {
            return $d;
        }

        $ubah = ['nama' => trim($d['nama'])];
        if ($request->hasFile('gambar')) {
            $this->hapusGambar($k->gambar);
            $ubah['gambar'] = $this->simpanGambar($request);
        } elseif ($request->boolean('hapus_gambar')) {
            $this->hapusGambar($k->gambar);
            $ubah['gambar'] = null;
        }
        $k->update($ubah);

        return response()->json(['data' => $this->bentukKategori($k->loadCount('produk'))]);
    }

    public function kategoriHapus(Request $request, string $id): JsonResponse
    {
        $k = $this->temukan(Kategori::class, $id);
        if (! $k) {
            return Problem::tidakDitemukan($request, 'Kategori tidak ditemukan', 'Kategori dengan ID tersebut tidak ada.');
        }
        $this->hapusGambar($k->gambar);
        $k->delete();

        return response()->json(['data' => ['dihapus' => true]]);
    }

    // ---------- Produk ----------

    public function produkDaftar(): JsonResponse
    {
        $data = Produk::with(['kategori', 'varian', 'galeri'])->orderBy('nama')->get()
            ->map(fn ($p) => $this->bentukProduk($p))->values()->all();

        return response()->json(['data' => $data]);
    }

    public function produkDetail(Request $request, string $id): JsonResponse
    {
        $p = $this->temukan(Produk::class, $id);
        if (! $p) {
            return Problem::tidakDitemukan($request, 'Produk tidak ditemukan', 'Produk dengan ID tersebut tidak ada.');
        }

        return response()->json(['data' => $this->bentukProduk($p->load(['kategori', 'varian', 'galeri']))]);
    }

    public function produkBuat(Request $request): JsonResponse
    {
        $d = $this->cekProduk($request);
        if ($d instanceof JsonResponse) {
            return $d;
        }
        [$data, $varian] = $d;

        $p = DB::transaction(function () use ($request, $data, $varian) {
            $p = Produk::create($data + ['gambar' => $this->simpanGambar($request)]);
            foreach ($varian as $v) {
                $p->varian()->create($v);
            }

            return $p;
        });

        return response()->json(['data' => $this->bentukProduk($p->load(['kategori', 'varian', 'galeri']))], 201);
    }

    public function produkUbah(Request $request, string $id): JsonResponse
    {
        $p = $this->temukan(Produk::class, $id);
        if (! $p) {
            return Problem::tidakDitemukan($request, 'Produk tidak ditemukan', 'Produk dengan ID tersebut tidak ada.');
        }
        $d = $this->cekProduk($request);
        if ($d instanceof JsonResponse) {
            return $d;
        }
        [$data, $varian] = $d;

        DB::transaction(function () use ($request, $p, $data, $varian) {
            if ($request->hasFile('gambar')) {
                $this->hapusGambar($p->gambar);
                $data['gambar'] = $this->simpanGambar($request);
            } elseif ($request->boolean('hapus_gambar')) {
                $this->hapusGambar($p->gambar);
                $data['gambar'] = null;
            }
            $p->update($data);

            $ada = $p->varian()->get()->keyBy(fn ($v) => mb_strtolower($v->ukuran.'|'.$v->warna));
            $tetap = [];
            foreach ($varian as $v) {
                $kunci = mb_strtolower($v['ukuran'].'|'.$v['warna']);
                if ($ada->has($kunci)) {
                    $ada[$kunci]->update(['kode_warna' => $v['kode_warna'], 'stok' => $v['stok']]);
                    $tetap[] = $kunci;
                } else {
                    $p->varian()->create($v);
                }
            }
            foreach ($ada as $kunci => $v) {
                if (! in_array($kunci, $tetap, true)) {
                    $v->delete();
                }
            }
        });

        return response()->json(['data' => $this->bentukProduk($p->fresh(['kategori', 'varian', 'galeri']))]);
    }

    public function produkHapus(Request $request, string $id): JsonResponse
    {
        $p = $this->temukan(Produk::class, $id);
        if (! $p) {
            return Problem::tidakDitemukan($request, 'Produk tidak ditemukan', 'Produk dengan ID tersebut tidak ada.');
        }
        $this->hapusGambar($p->gambar);
        foreach ($p->galeri as $g) { $this->hapusGambar($g->nama); }
        $p->delete();

        return response()->json(['data' => ['dihapus' => true]]);
    }

    // ---------- Pembantu ----------

    private function cekProduk(Request $request): array|JsonResponse
    {
        $in = $this->cek($request, [
            'kategori_id' => 'nullable|uuid|exists:kategori,id',
            'nama' => 'required|string|max:120',
            'deskripsi' => 'nullable|string|max:2000',
            'harga' => 'required|integer|min:1|max:100000000',
            'harga_diskon' => 'nullable|integer|min:1|lt:harga',
            'berat_gram' => 'required|integer|min:1|max:50000',
            'aktif' => 'nullable|boolean',
            'hapus_gambar' => 'nullable|boolean',
            'gambar' => self::ATURAN_GAMBAR,
            'varian_json' => 'required|string',
        ]);
        if ($in instanceof JsonResponse) {
            return $in;
        }

        $arr = json_decode((string) $request->input('varian_json'), true);
        $vv = $this->cek(new Request(['varian' => is_array($arr) ? $arr : []]), [
            'varian' => 'required|array|min:1|max:100',
            'varian.*.ukuran' => 'required|string|max:10',
            'varian.*.warna' => 'required|string|max:30',
            'varian.*.kode_warna' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'varian.*.stok' => 'required|integer|min:0|max:100000',
        ], $request);
        if ($vv instanceof JsonResponse) {
            return $vv;
        }

        $varian = [];
        $dilihat = [];
        foreach ($vv['varian'] as $v) {
            $ukuran = trim($v['ukuran']);
            $warna = trim($v['warna']);
            $kunci = mb_strtolower($ukuran.'|'.$warna);
            if (isset($dilihat[$kunci])) {
                return Problem::validasi($request, ValidationException::withMessages(['varian' => ['Kombinasi ukuran dan warna ganda: '.$ukuran.' / '.$warna.'.']]));
            }
            $dilihat[$kunci] = true;
            $varian[] = ['ukuran' => $ukuran, 'warna' => $warna, 'kode_warna' => strtolower($v['kode_warna']), 'stok' => (int) $v['stok']];
        }

        $data = [
            'kategori_id' => ($in['kategori_id'] ?? null) ?: null,
            'nama' => trim($in['nama']),
            'deskripsi' => (($in['deskripsi'] ?? '') !== '') ? $in['deskripsi'] : null,
            'harga' => (int) $in['harga'],
            'harga_diskon' => (isset($in['harga_diskon']) && $in['harga_diskon'] !== '') ? (int) $in['harga_diskon'] : null,
            'berat_gram' => (int) $in['berat_gram'],
            'aktif' => $request->boolean('aktif', true),
        ];

        return [$data, $varian];
    }

    private function cek(Request $request, array $aturan, ?Request $asli = null): array|JsonResponse
    {
        $v = Validator::make($request->all(), $aturan);
        if ($v->fails()) {
            return Problem::validasi($asli ?? $request, new ValidationException($v));
        }

        return $v->validated();
    }

    private function temukan(string $kelas, string $id)
    {
        return Str::isUuid($id) ? $kelas::find($id) : null;
    }

    private function slugUnik(string $nama): string
    {
        $dasar = Str::slug($nama) ?: 'kategori';
        $slug = $dasar;
        $n = 2;
        while (Kategori::where('slug', $slug)->exists()) {
            $slug = $dasar.'-'.$n++;
        }

        return $slug;
    }

    private function simpanGambar(Request $request): ?string
    {
        $f = $request->file('gambar');
        if (! $f) {
            return null;
        }
        $nama = $f->hashName();
        $f->storeAs('katalog', $nama, 'local');

        return $nama;
    }

    private function hapusGambar(?string $nama): void
    {
        if ($nama) {
            Storage::disk('local')->delete('katalog/'.$nama);
        }
    }

    private function bentukKategori(Kategori $k): array
    {
        return [
            'id' => $k->id, 'nama' => $k->nama, 'slug' => $k->slug,
            'gambar' => $k->gambar_url, 'jumlah_produk' => (int) ($k->produk_count ?? 0),
        ];
    }

    private function bentukProduk(Produk $p): array
    {
        return [
            'id' => $p->id,
            'kategori_id' => $p->kategori_id,
            'kategori' => $p->kategori ? ['id' => $p->kategori->id, 'nama' => $p->kategori->nama, 'slug' => $p->kategori->slug] : null,
            'nama' => $p->nama,
            'deskripsi' => $p->deskripsi,
            'harga' => (int) $p->harga,
            'harga_diskon' => $p->harga_diskon !== null ? (int) $p->harga_diskon : null,
            'berat_gram' => (int) $p->berat_gram,
            'aktif' => (bool) $p->aktif,
            'gambar' => $p->galeri->first()?->url ?? $p->gambar_url,
            'galeri' => $p->galeri->map(fn ($g) => ['id' => $g->id, 'url' => $g->url, 'warna' => $g->warna])->values()->all(),
            'total_stok' => (int) $p->varian->sum('stok'),
            'varian' => $p->varian->sortBy([['ukuran', 'asc'], ['warna', 'asc']])->map(fn ($v) => [
                'id' => $v->id, 'ukuran' => $v->ukuran, 'warna' => $v->warna,
                'kode_warna' => $v->kode_warna, 'stok' => (int) $v->stok,
            ])->values()->all(),
        ];
    }
}
