<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Services\PemrosesPembayaran;
use Database\Seeders\BarangSeeder;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StokTest extends TestCase
{
    use RefreshDatabase;

    private const KEMEJA = 'a91e3c55-0d4b-4c1a-8e72-6f3b9d1a2c07';
    private const EVENT_ID = '3f1b2c4d-5e6f-4a7b-8c9d-0e1f2a3b4c5d';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.jwt.secret' => str_repeat('k', 64)]);
        $this->seed(BarangSeeder::class);
    }

    private function auth(string $role): array
    {
        $token = JWT::encode([
            'iss' => 'auctora-auth', 'sub' => '1', 'username' => 'uji', 'role' => $role,
            'iat' => time(), 'exp' => time() + 3600,
        ], config('services.jwt.secret'), 'HS256');

        return ['Authorization' => 'Bearer '.$token];
    }

    private function event(int $jumlah): array
    {
        return [
            'event_id' => self::EVENT_ID,
            'nama_event' => 'PembayaranDikonfirmasi',
            'versi' => 1,
            'data' => ['item' => [['barang_id' => self::KEMEJA, 'jumlah' => $jumlah]]],
        ];
    }

    public function test_tanpa_token_menghasilkan_401(): void
    {
        $this->getJson('/api/v1/barang')
            ->assertStatus(401)
            ->assertHeader('WWW-Authenticate', 'Bearer');
    }

    public function test_operator_boleh_melihat_daftar_barang(): void
    {
        $this->withHeaders($this->auth('operator'))->getJson('/api/v1/barang')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonStructure(['data' => [['id', 'nama', 'harga', 'stok']]]);
    }

    public function test_detail_barang_dan_404_problem_details(): void
    {
        $this->withHeaders($this->auth('operator'))->getJson('/api/v1/barang/'.self::KEMEJA)
            ->assertOk()->assertJsonPath('nama', 'Kemeja Flanel Pria');

        $res = $this->withHeaders($this->auth('operator'))
            ->getJson('/api/v1/barang/99999999-9999-4999-8999-999999999999');
        $res->assertStatus(404)->assertJsonPath('status', 404);
        $this->assertStringContainsString('application/problem+json', $res->headers->get('Content-Type'));
    }

    public function test_operator_tidak_boleh_mengubah_stok(): void
    {
        $this->withHeaders($this->auth('operator'))
            ->patchJson('/api/v1/barang/'.self::KEMEJA.'/stok', ['stok' => 7])
            ->assertStatus(403);
    }

    public function test_pemilik_mengubah_stok(): void
    {
        $this->withHeaders($this->auth('pemilik'))
            ->patchJson('/api/v1/barang/'.self::KEMEJA.'/stok', ['stok' => 7])
            ->assertOk()->assertJsonPath('stok', 7);

        $this->assertSame(7, Barang::find(self::KEMEJA)->stok);
    }

    public function test_stok_negatif_ditolak_422(): void
    {
        $this->withHeaders($this->auth('pemilik'))
            ->patchJson('/api/v1/barang/'.self::KEMEJA.'/stok', ['stok' => -1])
            ->assertStatus(422);
    }

    public function test_event_mengurangi_stok_dan_idempoten(): void
    {
        $pemroses = app(PemrosesPembayaran::class);

        $this->assertTrue($pemroses->tangani($this->event(3)));
        $this->assertSame(47, Barang::find(self::KEMEJA)->stok);

        $this->assertFalse($pemroses->tangani($this->event(3)));
        $this->assertSame(47, Barang::find(self::KEMEJA)->stok);
    }

    public function test_stok_tidak_menjadi_negatif(): void
    {
        app(PemrosesPembayaran::class)->tangani($this->event(999));

        $this->assertSame(0, Barang::find(self::KEMEJA)->stok);
    }
}
