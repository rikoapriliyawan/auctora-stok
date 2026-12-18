<?php

namespace Tests\Feature;

use App\Models\VarianProduk;
use Database\Seeders\KatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['toko.service_key' => 'rahasia']);
        $this->seed(KatalogSeeder::class);
    }

    private function kirim(string $path, array $items, string $kunci = 'rahasia')
    {
        return $this->withHeaders(['X-Service-Key' => $kunci])->postJson('/api/v1/internal/'.$path, ['items' => $items]);
    }

    public function test_tanpa_atau_salah_kunci_ditolak(): void
    {
        $v = VarianProduk::first();
        $this->postJson('/api/v1/internal/reservasi', ['items' => [['varian_id' => $v->id, 'qty' => 1]]])->assertStatus(401);
        $this->kirim('reservasi', [['varian_id' => $v->id, 'qty' => 1]], 'salah')->assertStatus(401);
    }

    public function test_reservasi_mengurangi_stok_dan_mengembalikan_harga(): void
    {
        $v = VarianProduk::first();

        $this->kirim('reservasi', [['varian_id' => $v->id, 'qty' => 2]])
            ->assertOk()
            ->assertJsonPath('data.items.0.qty', 2)
            ->assertJsonStructure(['data' => ['items' => [['varian_id', 'nama', 'harga', 'berat_gram']]]]);

        $this->assertSame(8, (int) $v->fresh()->stok);
    }

    public function test_stok_tidak_cukup_ditolak_tanpa_mengubah_data(): void
    {
        $v = VarianProduk::first();

        $this->kirim('reservasi', [['varian_id' => $v->id, 'qty' => 11]])->assertStatus(409);
        $this->assertSame(10, (int) $v->fresh()->stok);
    }

    public function test_rilis_mengembalikan_stok(): void
    {
        $v = VarianProduk::first();
        $this->kirim('reservasi', [['varian_id' => $v->id, 'qty' => 3]])->assertOk();
        $this->kirim('rilis', [['varian_id' => $v->id, 'qty' => 3]])->assertOk();

        $this->assertSame(10, (int) $v->fresh()->stok);
    }
}
