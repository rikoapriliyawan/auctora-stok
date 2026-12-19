<?php

namespace Tests\Feature;

use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GaleriProdukTest extends TestCase
{
    use RefreshDatabase;

    private function jwtGaleri(string $role): string
    {
        $kunci = (string) (config('services.jwt.secret') ?: env('JWT_SECRET'));

        return JWT::encode([
            'iss' => 'auctora-auth', 'sub' => 'pengguna-uji', 'username' => $role.'-uji',
            'role' => $role, 'iat' => time() - 10, 'exp' => time() + 3600,
        ], $kunci, 'HS256');
    }

    private function pemilik()
    {
        return $this->withToken($this->jwtGaleri('pemilik'));
    }

    private function buatProduk(): string
    {
        return $this->pemilik()->postJson('/api/v1/admin/produk', [
            'nama' => 'Kaos Polos', 'harga' => 65000, 'berat_gram' => 225, 'aktif' => 1,
            'varian_json' => json_encode([
                ['ukuran' => 'M', 'warna' => 'Putih', 'kode_warna' => '#f5f5f5', 'stok' => 5],
                ['ukuran' => 'M', 'warna' => 'Hitam', 'kode_warna' => '#111111', 'stok' => 3],
            ]),
        ])->assertCreated()->json('data.id');
    }

    private function unggah(string $id, array $berkas, ?string $warna)
    {
        return $this->pemilik()->post('/api/v1/admin/produk/'.$id.'/galeri', array_filter(['gambar' => $berkas, 'warna' => $warna]), ['Accept' => 'application/json']);
    }

    public function test_wajib_pemilik(): void
    {
        $id = $this->buatProduk();

        $this->withHeaders(['Authorization' => ''])->postJson('/api/v1/admin/produk/'.$id.'/galeri', [])->assertStatus(401);
        $this->withToken($this->jwtGaleri('operator'))->postJson('/api/v1/admin/produk/'.$id.'/galeri', [])->assertStatus(403);
    }

    public function test_unggah_beberapa_foto_per_warna_tampil_di_katalog(): void
    {
        Storage::fake('local');
        $id = $this->buatProduk();

        $this->unggah($id, [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')], 'putih')
            ->assertCreated()->assertJsonCount(2, 'data.galeri')->assertJsonPath('data.galeri.0.warna', 'Putih');
        $this->unggah($id, [UploadedFile::fake()->image('c.jpg')], 'Hitam')->assertCreated()->assertJsonCount(3, 'data.galeri');

        $r = $this->getJson('/api/v1/katalog/produk/'.$id)->assertOk()->assertJsonCount(3, 'data.galeri');
        $this->assertNotNull($r->json('data.gambar'));
        $this->assertSame('Hitam', $r->json('data.galeri.2.warna'));
    }

    public function test_warna_harus_ada_di_varian(): void
    {
        Storage::fake('local');
        $id = $this->buatProduk();

        $this->unggah($id, [UploadedFile::fake()->image('a.jpg')], 'Ungu')->assertStatus(422);
    }

    public function test_bukan_gambar_ditolak(): void
    {
        Storage::fake('local');
        $id = $this->buatProduk();

        $this->unggah($id, [UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')], null)->assertStatus(422);
    }

    public function test_hapus_foto(): void
    {
        Storage::fake('local');
        $id = $this->buatProduk();
        $r = $this->unggah($id, [UploadedFile::fake()->image('a.jpg')], 'Putih')->assertCreated();
        $gid = $r->json('data.galeri.0.id');
        $nama = basename((string) parse_url($r->json('data.galeri.0.url'), PHP_URL_PATH));
        Storage::disk('local')->assertExists('katalog/'.$nama);

        $this->pemilik()->deleteJson('/api/v1/admin/produk/'.$id.'/galeri/'.$gid)->assertOk()->assertJsonCount(0, 'data.galeri');

        Storage::disk('local')->assertMissing('katalog/'.$nama);
    }

    public function test_hapus_produk_menghapus_berkas_foto(): void
    {
        Storage::fake('local');
        $id = $this->buatProduk();
        $r = $this->unggah($id, [UploadedFile::fake()->image('a.jpg')], null)->assertCreated();
        $nama = basename((string) parse_url($r->json('data.galeri.0.url'), PHP_URL_PATH));

        $this->pemilik()->deleteJson('/api/v1/admin/produk/'.$id)->assertOk();

        Storage::disk('local')->assertMissing('katalog/'.$nama);
    }
}
