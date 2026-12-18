<?php

namespace Tests\Feature;

use App\Models\Produk;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminKatalogTest extends TestCase
{
    use RefreshDatabase;

    private function jwtAdmin(string $role): string
    {
        $kunci = (string) (config('services.jwt.secret') ?: env('JWT_SECRET'));

        return JWT::encode([
            'iss' => 'auctora-auth', 'sub' => 'pengguna-uji', 'username' => $role.'-uji',
            'role' => $role, 'iat' => time() - 10, 'exp' => time() + 3600,
        ], $kunci, 'HS256');
    }

    private function pemilik()
    {
        return $this->withToken($this->jwtAdmin('pemilik'));
    }

    private function dataProduk(array $ubah = []): array
    {
        return array_merge([
            'nama' => 'Dress Midi', 'deskripsi' => 'Dress elegan', 'harga' => 250000, 'harga_diskon' => 199000,
            'berat_gram' => 450, 'aktif' => 1,
            'varian_json' => json_encode([
                ['ukuran' => 'S', 'warna' => 'Merah', 'kode_warna' => '#ff0000', 'stok' => 5],
                ['ukuran' => 'M', 'warna' => 'Merah', 'kode_warna' => '#ff0000', 'stok' => 3],
            ]),
        ], $ubah);
    }

    public function test_wajib_pemilik(): void
    {
        $this->withHeaders(['Authorization' => ''])->getJson('/api/v1/admin/produk')->assertStatus(401);
        $this->withToken($this->jwtAdmin('operator'))->getJson('/api/v1/admin/produk')->assertStatus(403);
    }

    public function test_kategori_dengan_gambar_dan_gambar_publik(): void
    {
        Storage::fake('local');

        $r = $this->pemilik()
            ->post('/api/v1/admin/kategori', ['nama' => 'Dress', 'gambar' => UploadedFile::fake()->image('d.jpg')], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.slug', 'dress');

        $nama = basename((string) parse_url($r->json('data.gambar'), PHP_URL_PATH));
        Storage::disk('local')->assertExists('katalog/'.$nama);
        $this->get('/api/v1/katalog/gambar/'.$nama)->assertOk();
    }

    public function test_hapus_kategori_melepas_produk(): void
    {
        $kid = $this->pemilik()->postJson('/api/v1/admin/kategori', ['nama' => 'Dress'])->assertCreated()->json('data.id');
        $this->pemilik()->postJson('/api/v1/admin/produk', $this->dataProduk(['kategori_id' => $kid]))->assertCreated();

        $this->pemilik()->deleteJson('/api/v1/admin/kategori/'.$kid)->assertOk();

        $this->assertNull(Produk::first()->kategori_id);
    }

    public function test_buat_produk_tampil_di_katalog_publik(): void
    {
        $this->pemilik()->postJson('/api/v1/admin/produk', $this->dataProduk())
            ->assertCreated()->assertJsonPath('data.total_stok', 8)->assertJsonPath('data.harga_diskon', 199000);

        $this->getJson('/api/v1/katalog/produk?q=dress')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.harga_efektif', 199000);
    }

    public function test_produk_nonaktif_tidak_tampil_publik(): void
    {
        $this->pemilik()->postJson('/api/v1/admin/produk', $this->dataProduk(['aktif' => 0]))->assertCreated();

        $this->getJson('/api/v1/katalog/produk?q=dress')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_ubah_produk_menyinkronkan_varian(): void
    {
        $id = $this->pemilik()->postJson('/api/v1/admin/produk', $this->dataProduk())->json('data.id');

        $this->pemilik()->postJson('/api/v1/admin/produk/'.$id, $this->dataProduk([
            'varian_json' => json_encode([
                ['ukuran' => 'S', 'warna' => 'Merah', 'kode_warna' => '#ff0000', 'stok' => 9],
                ['ukuran' => 'L', 'warna' => 'Merah', 'kode_warna' => '#ff0000', 'stok' => 2],
            ]),
        ]))->assertOk()->assertJsonPath('data.total_stok', 11)->assertJsonCount(2, 'data.varian');

        $this->assertDatabaseMissing('varian_produk', ['ukuran' => 'M']);
        $this->assertDatabaseHas('varian_produk', ['ukuran' => 'S', 'stok' => 9]);
    }

    public function test_validasi_produk(): void
    {
        $this->pemilik()->postJson('/api/v1/admin/produk', $this->dataProduk(['harga_diskon' => 300000]))->assertStatus(422);
        $this->pemilik()->postJson('/api/v1/admin/produk', $this->dataProduk([
            'varian_json' => json_encode([
                ['ukuran' => 'S', 'warna' => 'Merah', 'kode_warna' => '#ff0000', 'stok' => 1],
                ['ukuran' => 's', 'warna' => 'merah', 'kode_warna' => '#ff0000', 'stok' => 1],
            ]),
        ]))->assertStatus(422);
        $this->pemilik()->postJson('/api/v1/admin/produk', $this->dataProduk([
            'varian_json' => json_encode([['ukuran' => 'S', 'warna' => 'Merah', 'kode_warna' => 'merah', 'stok' => 1]]),
        ]))->assertStatus(422);
        $this->assertDatabaseCount('produk', 0);
    }

    public function test_hapus_produk(): void
    {
        $id = $this->pemilik()->postJson('/api/v1/admin/produk', $this->dataProduk())->json('data.id');

        $this->pemilik()->deleteJson('/api/v1/admin/produk/'.$id)->assertOk();

        $this->assertDatabaseCount('produk', 0);
        $this->assertDatabaseCount('varian_produk', 0);
    }

    public function test_gambar_tidak_ada_404(): void
    {
        Storage::fake('local');

        $this->get('/api/v1/katalog/gambar/tidak-ada.jpg')->assertNotFound();
    }
}
