<?php

namespace App\Http\Controllers;

use App\Models\TokoHalaman;
use App\Support\HtmlBersih;
use App\Support\Problem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class HalamanTokoController extends Controller
{
    private const BAWAAN = [
        'tentang-kami' => [
            'judul' => 'Tentang Kami',
            'konten' => '<div>Auctora Collection adalah toko pakaian yang berjualan lewat TikTok LIVE dan toko online ini. Isi halaman ini dapat diubah pemilik toko dari panel admin.</div>',
        ],
        'cara-belanja' => [
            'judul' => 'Cara Belanja',
            'konten' => '<ol><li>Pilih produk di katalog, lalu pilih ukuran dan warna.</li><li>Masukkan ke keranjang dan klik Lanjut ke Checkout.</li><li>Isi alamat, pilih kota dan pengiriman.</li><li>Bayar lewat transfer bank atau Midtrans.</li><li>Pantau status pesanan di halaman Lacak Pesanan memakai nomor WhatsApp.</li></ol>',
        ],
    ];

    public function tampil(Request $request, string $slug): JsonResponse
    {
        if (! isset(self::BAWAAN[$slug])) {
            return Problem::tidakDitemukan($request, 'Halaman tidak ditemukan', 'Halaman tersebut tidak dikenal.');
        }

        return response()->json(['data' => $this->bentuk($slug, TokoHalaman::where('slug', $slug)->first())]);
    }

    public function simpan(Request $request, string $slug): JsonResponse
    {
        if (! isset(self::BAWAAN[$slug])) {
            return Problem::tidakDitemukan($request, 'Halaman tidak ditemukan', 'Halaman tersebut tidak dikenal.');
        }

        $v = Validator::make($request->all(), [
            'judul' => 'required|string|max:120',
            'konten' => 'nullable|string|max:50000',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:1900',
            'hapus_gambar' => 'nullable|boolean',
        ]);
        if ($v->fails()) {
            return Problem::validasi($request, new ValidationException($v));
        }
        $d = $v->validated();

        $h = TokoHalaman::firstOrNew(['slug' => $slug]);
        $h->judul = trim($d['judul']);
        $h->konten = HtmlBersih::bersihkan((string) ($d['konten'] ?? ''));

        if ($request->hasFile('gambar')) {
            $this->hapusBanner($h->banner);
            $f = $request->file('gambar');
            $nama = $f->hashName();
            $f->storeAs('katalog', $nama, 'local');
            $h->banner = $nama;
        } elseif ($request->boolean('hapus_gambar')) {
            $this->hapusBanner($h->banner);
            $h->banner = null;
        }

        $h->save();

        return response()->json(['data' => $this->bentuk($slug, $h)]);
    }

    private function hapusBanner(?string $nama): void
    {
        if ($nama) {
            Storage::disk('local')->delete('katalog/'.$nama);
        }
    }

    private function bentuk(string $slug, ?TokoHalaman $h): array
    {
        $b = self::BAWAAN[$slug];

        return [
            'slug' => $slug,
            'judul' => $h->judul ?? $b['judul'],
            'konten' => $h ? (string) $h->konten : $b['konten'],
            'banner' => ($h && $h->banner) ? rtrim((string) config('toko.public_url'), '/').'/api/v1/katalog/gambar/'.$h->banner : null,
            'diperbarui' => $h?->updated_at?->toIso8601String(),
        ];
    }
}
