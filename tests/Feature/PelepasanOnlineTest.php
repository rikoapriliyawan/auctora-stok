<?php
namespace Tests\Feature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
class PelepasanOnlineTest extends TestCase {
 use RefreshDatabase;
 public function test_release_once():void {
  config(['checkout.key'=>str_repeat('k',64)]);$id=(string)Str::uuid();$b=(string)Str::uuid();
  DB::table('barang')->insert(['id'=>$b,'nama'=>'Uji','harga'=>10000,'stok'=>8,'created_at'=>now(),'updated_at'=>now()]);
  DB::table('alokasi_online')->insert(['id'=>$id,'fingerprint'=>str_repeat('x',64),'item'=>json_encode([['barang_id'=>$b,'jumlah'=>2]]),'created_at'=>now(),'updated_at'=>now()]);
  $url='/api/v1/internal/alokasi-online/'.$id.'/lepas';$this->postJson($url)->assertUnauthorized();$this->withHeader('X-Checkout-Key',str_repeat('k',64));\Illuminate\Support\Facades\Http::fake(['*/internal/transfer/*'=>\Illuminate\Support\Facades\Http::response(['status'=>'dibatalkan'])]);$this->postJson($url)->assertOk();$this->postJson($url)->assertOk();$this->assertDatabaseHas('barang',['id'=>$b,'stok'=>10]);$this->assertNotNull(DB::table('alokasi_online')->where('id',$id)->value('released_at'));
 }
}
