<?php

namespace Database\Seeders;

use App\Models\Barang;
use Illuminate\Database\Seeder;

class BarangSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            ['id' => 'a91e3c55-0d4b-4c1a-8e72-6f3b9d1a2c07', 'nama' => 'Kemeja Flanel Pria', 'harga' => 92500, 'stok' => 50],
            ['id' => 'b2c4d6e8-1a3b-4c5d-8e7f-9a0b1c2d3e4f', 'nama' => 'Dress Floral Wanita', 'harga' => 135000, 'stok' => 30],
            ['id' => 'c3d5e7f9-2b4c-4d6e-9f80-0b1c2d3e4f5a', 'nama' => 'Hoodie Oversize', 'harga' => 175000, 'stok' => 25],
            ['id' => 'd4e6f8a0-3c5d-4e7f-a091-1c2d3e4f5a6b', 'nama' => 'Celana Kulot', 'harga' => 99000, 'stok' => 40],
            ['id' => 'e5f7a9b1-4d6e-4f80-b1a2-2d3e4f5a6b7c', 'nama' => 'Kaos Polos', 'harga' => 55000, 'stok' => 100],
        ];

        foreach ($daftar as $b) {
            Barang::updateOrCreate(['id' => $b['id']], $b);
        }
    }
}
