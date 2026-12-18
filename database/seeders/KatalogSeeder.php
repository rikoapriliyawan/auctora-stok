<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\VarianProduk;
use Illuminate\Database\Seeder;

class KatalogSeeder extends Seeder
{
    public function run(): void
    {
        $kategori = [];
        foreach (['Atasan' => 'atasan', 'Bawahan' => 'bawahan', 'Outer' => 'outer'] as $nama => $slug) {
            $kategori[$slug] = Kategori::firstOrCreate(['slug' => $slug], ['nama' => $nama]);
        }

        $produk = [
            ['Kemeja Linen Oversize', 'atasan', 189000, 149000, 'Kemeja linen adem, potongan oversize.'],
            ['Kaos Basic Cotton', 'atasan', 99000, null, 'Kaos katun combed 30s, nyaman dipakai harian.'],
            ['Blouse Satin', 'atasan', 159000, null, 'Blouse satin jatuh dan elegan.'],
            ['Celana Kulot', 'bawahan', 175000, 139000, 'Kulot lebar, bahan crinkle tidak mudah kusut.'],
            ['Rok Plisket', 'bawahan', 145000, null, 'Rok plisket panjang dengan pinggang karet.'],
            ['Cardigan Rajut', 'outer', 205000, null, 'Cardigan rajut tebal untuk lapisan luar.'],
            ['Blazer Crop', 'outer', 265000, 225000, 'Blazer crop formal sekaligus kasual.'],
        ];

        $warna = [['Hitam', '#111111'], ['Putih', '#f5f5f5'], ['Navy', '#1f2a44']];

        foreach ($produk as [$nama, $slug, $harga, $diskon, $desk]) {
            $p = Produk::firstOrCreate(['nama' => $nama], [
                'kategori_id' => $kategori[$slug]->id,
                'deskripsi' => $desk,
                'harga' => $harga,
                'harga_diskon' => $diskon,
                'berat_gram' => 400,
            ]);

            foreach (['S', 'M', 'L'] as $ukuran) {
                foreach ($warna as [$namaWarna, $kode]) {
                    VarianProduk::firstOrCreate(
                        ['produk_id' => $p->id, 'ukuran' => $ukuran, 'warna' => $namaWarna],
                        ['kode_warna' => $kode, 'stok' => 10]
                    );
                }
            }
        }
    }
}
