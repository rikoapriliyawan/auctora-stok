<?php

namespace Tests\Feature;

use Database\Seeders\KatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_produk_publik_tanpa_token(): void
    {
        $this->seed(KatalogSeeder::class);

        $this->getJson('/api/v1/katalog/produk')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'nama', 'harga_efektif', 'kategori', 'varian']]]);
    }

    public function test_filter_kategori_dan_pencarian(): void
    {
        $this->seed(KatalogSeeder::class);

        $r = $this->getJson('/api/v1/katalog/produk?kategori=atasan')->assertOk();
        $this->assertNotEmpty($r->json('data'));
        $this->assertTrue(collect($r->json('data'))->every(fn ($p) => $p['kategori']['slug'] === 'atasan'));

        $c = $this->getJson('/api/v1/katalog/produk?q=kemeja')->assertOk();
        $this->assertCount(1, $c->json('data'));
    }

    public function test_detail_dan_tidak_ditemukan(): void
    {
        $this->seed(KatalogSeeder::class);

        $id = $this->getJson('/api/v1/katalog/produk')->json('data.0.id');
        $this->getJson("/api/v1/katalog/produk/{$id}")->assertOk()->assertJsonPath('data.id', $id);

        $this->getJson('/api/v1/katalog/produk/bukan-uuid')->assertNotFound();
        $this->getJson('/api/v1/katalog/produk/11111111-1111-4111-8111-111111111111')->assertNotFound();
    }

    public function test_kategori_publik(): void
    {
        $this->seed(KatalogSeeder::class);

        $this->getJson('/api/v1/katalog/kategori')->assertOk()->assertJsonCount(3, 'data');
    }
}
