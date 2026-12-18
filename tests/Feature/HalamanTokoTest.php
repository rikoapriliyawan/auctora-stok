<?php

namespace Tests\Feature;

use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HalamanTokoTest extends TestCase
{
    use RefreshDatabase;

    private function jwtHalaman(string $role): string
    {
        $kunci = (string) (config('services.jwt.secret') ?: env('JWT_SECRET'));

        return JWT::encode([
            'iss' => 'auctora-auth', 'sub' => 'pengguna-uji', 'username' => $role.'-uji',
            'role' => $role, 'iat' => time() - 10, 'exp' => time() + 3600,
        ], $kunci, 'HS256');
    }

    private function pemilik()
    {
        return $this->withToken($this->jwtHalaman('pemilik'));
    }

    public function test_publik_memakai_isi_bawaan_bila_belum_diedit(): void
    {
        $this->getJson('/api/v1/katalog/halaman/tentang-kami')
            ->assertOk()->assertJsonPath('data.judul', 'Tentang Kami')->assertJsonPath('data.banner', null);
    }

    public function test_slug_tidak_dikenal_404(): void
    {
        $this->getJson('/api/v1/katalog/halaman/lain')->assertNotFound();
    }

    public function test_admin_wajib_pemilik(): void
    {
        $this->withHeaders(['Authorization' => ''])->getJson('/api/v1/admin/halaman/tentang-kami')->assertStatus(401);
        $this->withToken($this->jwtHalaman('operator'))->getJson('/api/v1/admin/halaman/tentang-kami')->assertStatus(403);
    }

    public function test_simpan_membersihkan_html(): void
    {
        $kotor = '<div>Halo <strong>dunia</strong><script>alert(1)</script><a href="javascript:alert(2)" onclick="x()">klik</a> <a href="https://auctora.id" onmouseover="y()">aman</a><iframe src="https://jahat.test"></iframe></div>';

        $this->pemilik()->postJson('/api/v1/admin/halaman/tentang-kami', ['judul' => 'Tentang Auctora', 'konten' => $kotor])
            ->assertOk()->assertJsonPath('data.judul', 'Tentang Auctora');

        $konten = (string) $this->getJson('/api/v1/katalog/halaman/tentang-kami')->assertOk()->json('data.konten');

        $this->assertStringContainsString('<strong>dunia</strong>', $konten);
        $this->assertStringContainsString('href="https://auctora.id"', $konten);
        $this->assertStringContainsString('rel="noopener noreferrer"', $konten);
        $this->assertStringNotContainsString('script', $konten);
        $this->assertStringNotContainsString('alert', $konten);
        $this->assertStringNotContainsString('onclick', $konten);
        $this->assertStringNotContainsString('onmouseover', $konten);
        $this->assertStringNotContainsString('javascript', $konten);
        $this->assertStringNotContainsString('iframe', $konten);
    }

    public function test_banner_unggah_dan_hapus(): void
    {
        Storage::fake('local');

        $r = $this->pemilik()
            ->post('/api/v1/admin/halaman/cara-belanja', ['judul' => 'Cara Belanja', 'konten' => '<div>Langkah</div>', 'gambar' => UploadedFile::fake()->image('b.jpg', 1200, 400)], ['Accept' => 'application/json'])
            ->assertOk();

        $nama = basename((string) parse_url($r->json('data.banner'), PHP_URL_PATH));
        Storage::disk('local')->assertExists('katalog/'.$nama);

        $this->pemilik()->postJson('/api/v1/admin/halaman/cara-belanja', ['judul' => 'Cara Belanja', 'konten' => '<div>Langkah</div>', 'hapus_gambar' => true])
            ->assertOk()->assertJsonPath('data.banner', null);
        Storage::disk('local')->assertMissing('katalog/'.$nama);
    }

    public function test_validasi_judul_kosong(): void
    {
        $this->pemilik()->postJson('/api/v1/admin/halaman/tentang-kami', ['judul' => '', 'konten' => '<div>x</div>'])->assertStatus(422);
    }
}
