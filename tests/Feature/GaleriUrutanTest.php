<?php

namespace Tests\Feature;

use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GaleriUrutanTest extends TestCase
{
    use RefreshDatabase;

    private function jwtUrutan(string $role): string
    {
        $kunci = (string) (config('services.jwt.secret') ?: env('JWT_SECRET'));

        return JWT::encode([
            'iss' => 'auctora-auth', 'sub' => 'pengguna-uji', 'username' => $role.'-uji',
            'role' => $role, 'iat' => time() - 10, 'exp' => time() + 3600,
        ], $kunci, 'HS256');
    }

    private function pemilik()
    {
        return $this->withToken($this->jwtUrutan('pemilik'));
    }

    /** @return array{0: string, 1: array<int, string>} */
    private function produkDenganTigaFoto(): array
    {
        Storage::fake('local');
        $id = $this->pemilik()->postJson('/api/v1/admin/produk', [
            'nama' => 'Kaos Polos', 'harga' => 65000, 'berat_gram' => 225, 'aktif' => 1,
            'varian_json' => json_encode([['ukuran' => 'M', 'warna' => 'Putih', 'kode_warna' => '#f5f5f5', 'stok' => 5]]),
        ])->assertCreated()->json('data.id');

        $r = $this->pemilik()->post('/api/v1/admin/produk/'.$id.'/galeri', [
            'gambar' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg'), UploadedFile::fake()->image('c.jpg')],
            'warna' => 'Putih',
        ], ['Accept' => 'application/json'])->assertCreated();

        return [$id, array_column($r->json('data.galeri'), 'id')];
    }

    private function urutanKatalog(string $id): array
    {
        return array_column($this->getJson('/api/v1/katalog/produk/'.$id)->assertOk()->json('data.galeri'), 'id');
    }

    public function test_jadikan_utama_memindahkan_ke_depan_dan_menjadi_gambar_kartu(): void
    {
        [$id, $g] = $this->produkDenganTigaFoto();

        $this->pemilik()->postJson('/api/v1/admin/produk/'.$id.'/galeri/'.$g[2].'/pindah', ['arah' => 'awal'])->assertOk();

        $this->assertSame([$g[2], $g[0], $g[1]], $this->urutanKatalog($id));
        $utama = $this->getJson('/api/v1/katalog/produk/'.$id)->json('data');
        $this->assertSame($utama['galeri'][0]['url'], $utama['gambar']);
    }

    public function test_naik_dan_turun_menukar_posisi(): void
    {
        [$id, $g] = $this->produkDenganTigaFoto();

        $this->pemilik()->postJson('/api/v1/admin/produk/'.$id.'/galeri/'.$g[1].'/pindah', ['arah' => 'naik'])->assertOk();
        $this->assertSame([$g[1], $g[0], $g[2]], $this->urutanKatalog($id));

        $this->pemilik()->postJson('/api/v1/admin/produk/'.$id.'/galeri/'.$g[1].'/pindah', ['arah' => 'turun'])->assertOk();
        $this->assertSame([$g[0], $g[1], $g[2]], $this->urutanKatalog($id));
    }

    public function test_arah_tidak_valid_dan_foto_tidak_ada(): void
    {
        [$id, $g] = $this->produkDenganTigaFoto();

        $this->pemilik()->postJson('/api/v1/admin/produk/'.$id.'/galeri/'.$g[0].'/pindah', ['arah' => 'samping'])->assertStatus(422);
        $this->pemilik()->postJson('/api/v1/admin/produk/'.$id.'/galeri/11111111-1111-4111-8111-111111111111/pindah', ['arah' => 'awal'])->assertNotFound();
        $this->withHeaders(['Authorization' => ''])->postJson('/api/v1/admin/produk/'.$id.'/galeri/'.$g[0].'/pindah', ['arah' => 'awal'])->assertStatus(401);
    }
}
