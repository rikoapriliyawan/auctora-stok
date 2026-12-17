<?php
namespace App\Http\Controllers;
use App\Support\Problem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class AlokasiOnlineController extends Controller {
 public function store(Request $r){
  $key=config('checkout.key'); if(!is_string($key)||strlen($key)<32||!hash_equals($key,(string)$r->header('X-Checkout-Key')))return Problem::buat($r,'unauthorized','Unauthorized',401,'Akses internal diperlukan.');
  $d=$r->validate(['id'=>'required|uuid','item'=>'required|array|min:1|max:20','item.*.id'=>'required|uuid|distinct','item.*.jumlah'=>'required|integer|min:1|max:100']);
  usort($d['item'],fn($a,$b)=>strcmp($a['id'],$b['id']));$hash=hash('sha256',json_encode($d['item']));
  return DB::transaction(function()use($d,$hash,$r){
   DB::select('select pg_advisory_xact_lock(hashtext(?))',[$d['id']]);
   $old=DB::table('alokasi_online')->where('id',$d['id'])->first();
   if($old && $old->released_at !== null){
    return Problem::konflik($r,'alokasi-dibatalkan','Alokasi dibatalkan','Stok pesanan sudah dikembalikan.');
   }
   if($old)return $old->fingerprint===$hash?response()->json(['data'=>json_decode($old->item,true)]):Problem::konflik($r,'alokasi-ganda','Konflik','Isi pesanan berubah.');
   $rows=[];foreach($d['item'] as $i){
    $v=DB::table('varian_katalog as v')->join('produk_katalog as p','p.id','=','v.produk_id')->where('v.id',$i['id'])->where('p.aktif',true)->where('v.aktif',true)->where('v.mandiri',true)->lockForUpdate()->first(['v.barang_id','v.ukuran','v.warna','p.nama','p.berat_gram','p.harga_diskon']);
    if(!$v)return Problem::konflik($r,'varian-hilang','Varian tidak tersedia','Perbarui keranjang.');
    $rows[]=['v'=>$v,'jumlah'=>$i['jumlah']];
   }
   usort($rows,fn($a,$b)=>strcmp($a['v']->barang_id,$b['v']->barang_id));$hasil=[];
   foreach($rows as $row){$v=$row['v'];$b=DB::table('barang')->where('id',$v->barang_id)->lockForUpdate()->first();if(!$b||$b->stok<$row['jumlah'])return Problem::konflik($r,'stok-kurang','Stok kurang','Stok tidak mencukupi.');$hasil[]=['barang_id'=>$v->barang_id,'nama'=>mb_substr($v->nama.' '.$v->ukuran.'/'.$v->warna,0,100),'harga'=>$v->harga_diskon===null?(int)$b->harga:min((int)$b->harga,(int)$v->harga_diskon),'jumlah'=>$row['jumlah'],'berat_gram'=>(int)$v->berat_gram];}
   foreach($hasil as $i)DB::table('barang')->where('id',$i['barang_id'])->decrement('stok',$i['jumlah']);
   DB::table('alokasi_online')->insert(['id'=>$d['id'],'fingerprint'=>$hash,'item'=>json_encode($hasil),'created_at'=>now(),'updated_at'=>now()]);return response()->json(['data'=>$hasil]);
  });
 }
}
