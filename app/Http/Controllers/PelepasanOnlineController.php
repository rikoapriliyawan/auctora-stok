<?php
namespace App\Http\Controllers;
use App\Support\Problem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class PelepasanOnlineController extends Controller {
 public function store(Request $r,string $id){
  $key=config('checkout.key');if(!is_string($key)||strlen($key)<32||!hash_equals($key,(string)$r->header('X-Checkout-Key')))return Problem::buat($r,'unauthorized','Unauthorized',401,'Akses internal diperlukan.');
  try{$order=\Illuminate\Support\Facades\Http::acceptJson()->withHeaders(['X-Checkout-Key'=>$key])->timeout(8)->get(rtrim(config('checkout.pesanan_url'),'/').'/internal/transfer/'.$id);}catch(\Illuminate\Http\Client\ConnectionException $e){return Problem::buat($r,'pesanan-gagal','Pesanan tidak tersedia',503,'Periksa status pesanan sebelum melepas stok.');}
  if(!$order->successful()||$order->json('status')!=='dibatalkan')return Problem::konflik($r,'pesanan-aktif','Pesanan belum dibatalkan','Stok hanya dilepas untuk pesanan yang dibatalkan.');
  return DB::transaction(function()use($r,$id){
   DB::select('select pg_advisory_xact_lock(hashtext(?))',[$id]);
   $a=DB::table('alokasi_online')->where('id',$id)->lockForUpdate()->first();if(!$a)return Problem::tidakDitemukan($r,'Alokasi tidak ditemukan','Alokasi tidak ditemukan.');
   if($a->released_at!==null)return response()->json(['ok'=>true,'duplikat'=>true]);
   $items=json_decode($a->item,true,512,JSON_THROW_ON_ERROR);usort($items,fn($a,$b)=>strcmp($a['barang_id'],$b['barang_id']));
   foreach($items as $i){if((int)$i['jumlah']<1||!DB::table('barang')->where('id',$i['barang_id'])->lockForUpdate()->first())return Problem::konflik($r,'alokasi-invalid','Alokasi tidak valid','Periksa data alokasi.');}
   foreach($items as $i)DB::table('barang')->where('id',$i['barang_id'])->increment('stok',(int)$i['jumlah'],['updated_at'=>now()]);
   DB::table('alokasi_online')->where('id',$id)->update(['released_at'=>now(),'updated_at'=>now()]);return response()->json(['ok'=>true]);
  });
 }
}
