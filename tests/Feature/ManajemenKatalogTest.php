<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Firebase\JWT\JWT;
class ManajemenKatalogTest extends TestCase {
 use RefreshDatabase;
 private function pemilik():array {config(['services.jwt.secret'=>str_repeat('k',64)]);return ['Authorization'=>'Bearer '.JWT::encode(['iss'=>'auctora-auth','sub'=>'1','username'=>'uji','role'=>'pemilik','iat'=>time(),'exp'=>time()+3600],config('services.jwt.secret'),'HS256')];}
 public function test_varian_baru_memiliki_stok_sendiri_dan_bisa_dinonaktifkan():void {
  $h=$this->pemilik();$p=(string)Str::uuid();DB::table('produk_katalog')->insert(['id'=>$p,'nama'=>'Jacket','aktif'=>true]);
  $d=['ukuran'=>'M','warna'=>'Hitam','harga'=>100000,'stok'=>20,'kode_warna'=>'#222222'];
  $r=$this->postJson('/api/v1/admin/katalog/produk/'.$p.'/varian',$d,$h)->assertCreated();$v=$r->json('id');$b=$r->json('barang_id');
  $this->assertDatabaseHas('barang',['id'=>$b,'nama'=>'Jacket M/Hitam','stok'=>20]);
  $this->postJson('/api/v1/admin/katalog/produk/'.$p.'/varian',$d,$h)->assertConflict();
  $this->getJson('/api/v1/katalog')->assertJsonPath('data.0.total_stok',20);
  $this->patchJson('/api/v1/admin/katalog/varian/'.$v,['harga'=>110000,'stok'=>19,'stok_sebelum'=>20,'aktif'=>false,'kode_warna'=>'#222222'],$h)->assertOk();
  $this->getJson('/api/v1/katalog')->assertJsonCount(0,'data.0.varian');
  config(['checkout.key'=>str_repeat('a',64)]);
  if(DB::getDriverName()==='pgsql')$this->postJson('/api/v1/internal/alokasi-online',['id'=>(string)Str::uuid(),'item'=>[['id'=>$v,'jumlah'=>1]]],['X-Checkout-Key'=>str_repeat('a',64)])->assertConflict();
  $this->assertDatabaseHas('barang',['id'=>$b,'stok'=>19]);
 }
 public function test_rekonsiliasi_memindahkan_bukan_menggandakan_stok():void {
  $h=$this->pemilik();$p=(string)Str::uuid();$b=(string)Str::uuid();$v=(string)Str::uuid();
  DB::table('produk_katalog')->insert(['id'=>$p,'nama'=>'Celana','aktif'=>true]);DB::table('barang')->insert(['id'=>$b,'nama'=>'Celana','harga'=>80000,'stok'=>61]);DB::table('varian_katalog')->insert(['id'=>$v,'produk_id'=>$p,'barang_id'=>$b,'ukuran'=>'S','warna'=>'Hitam']);
  $this->getJson('/api/v1/katalog')->assertJsonCount(0,'data.0.varian');
  $d=['jumlah'=>30,'stok_sebelum'=>61,'konfirmasi'=>true];$url='/api/v1/admin/katalog/varian/'.$v.'/rekonsiliasi';$r=$this->postJson($url,$d,$h)->assertOk();
  $this->assertDatabaseHas('barang',['id'=>$b,'stok'=>31]);$this->assertDatabaseHas('barang',['id'=>$r->json('barang_id'),'stok'=>30]);$this->postJson($url,$d,$h)->assertConflict();$this->assertSame(61,(int)DB::table('barang')->sum('stok'));
 }
}
