<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\PemrosesPembayaran;
class AlokasiOnlineTest extends TestCase {
 use RefreshDatabase;
 public function test_alokasi_requires_internal_key():void{$this->postJson('/api/v1/internal/alokasi-online',[])->assertUnauthorized();}
 public function test_alokasi_idempoten_dan_event_tidak_memotong_lagi():void{
  if(DB::getDriverName()!=='pgsql')$this->markTestSkipped('Memerlukan PostgreSQL.');
  config(['checkout.key'=>str_repeat('a',64)]);$b=(string)Str::uuid();$p=(string)Str::uuid();$v=(string)Str::uuid();$id=(string)Str::uuid();
  DB::table('barang')->insert(['id'=>$b,'nama'=>'Uji','harga'=>55000,'stok'=>5]);DB::table('produk_katalog')->insert(['id'=>$p,'nama'=>'Uji','harga_diskon'=>50000,'berat_gram'=>250,'aktif'=>true]);DB::table('varian_katalog')->insert(['id'=>$v,'produk_id'=>$p,'barang_id'=>$b,'ukuran'=>'M','warna'=>'Hitam','aktif'=>true,'mandiri'=>true]);
  $data=['id'=>$id,'item'=>[['id'=>$v,'jumlah'=>2]]];$h=['X-Checkout-Key'=>str_repeat('a',64)];
  $this->postJson('/api/v1/internal/alokasi-online',$data,$h)->assertOk()->assertJsonPath('data.0.harga',50000);$this->postJson('/api/v1/internal/alokasi-online',$data,$h)->assertOk();$this->assertDatabaseHas('barang',['id'=>$b,'stok'=>3]);
  $data['id']=(string)Str::uuid();$data['item'][0]['jumlah']=4;$this->postJson('/api/v1/internal/alokasi-online',$data,$h)->assertConflict();$this->assertDatabaseHas('barang',['id'=>$b,'stok'=>3]);
  $event=['event_id'=>(string)Str::uuid(),'data'=>['pesanan_id'=>$id,'item'=>[['barang_id'=>$b,'jumlah'=>2]]]];$this->assertTrue(app(PemrosesPembayaran::class)->tangani($event));$this->assertFalse(app(PemrosesPembayaran::class)->tangani($event));$this->assertDatabaseHas('barang',['id'=>$b,'stok'=>3]);
 }
}
