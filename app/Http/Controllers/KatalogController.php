<?php
namespace App\Http\Controllers;
use App\Support\Problem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class KatalogController extends Controller {
 private const KONTEN=['brand','wa','hero','promo','flash_sale','tentang','cara_belanja'];
 public function index(Request $r){
  $d=$r->validate(['q'=>'nullable|string|max:100','kategori'=>'nullable|uuid']);
  $q=DB::table('produk_katalog')->where('aktif',true);
  if(!empty($d['q'])) $q->whereRaw('LOWER(nama) LIKE ?', ['%'.mb_strtolower($d['q']).'%']);
  if(!empty($d['kategori'])) $q->where('kategori_id',$d['kategori']);
  $produk=$q->orderBy('nama')->limit(200)->get();
  $v=DB::table('varian_katalog as v')->join('barang as b','b.id','=','v.barang_id')->whereIn('v.produk_id',$produk->pluck('id'))->get(['v.id','v.produk_id','v.barang_id','v.ukuran','v.warna','b.harga','b.stok'])->groupBy('produk_id');
  foreach($produk as $p){$p->varian=$v->get($p->id,collect()); foreach($p->varian as $i){$i->harga_jual=$p->harga_diskon!==null?min((int)$p->harga_diskon,(int)$i->harga):(int)$i->harga;}}
  return response()->json(['data'=>$produk]);
 }
 public function kategori(){return response()->json(['data'=>DB::table('kategori_katalog')->orderBy('nama')->get()]);}
 public function konten(){return response()->json(['data'=>DB::table('konten_toko')->pluck('nilai','kunci')]);}
 public function admin(){return response()->json(['data'=>['produk'=>DB::table('produk_katalog')->orderBy('nama')->get(),'kategori'=>DB::table('kategori_katalog')->orderBy('nama')->get(),'varian'=>DB::table('varian_katalog')->get(),'barang'=>DB::table('barang')->orderBy('nama')->get(),'konten'=>DB::table('konten_toko')->pluck('nilai','kunci')]]);}
 public function simpanKategori(Request $r){$d=$r->validate(['nama'=>'required|string|max:100|unique:kategori_katalog,nama']);$id=(string)Str::uuid();DB::table('kategori_katalog')->insert($d+['id'=>$id,'created_at'=>now(),'updated_at'=>now()]);return response()->json(['id'=>$id],201);}
 public function simpanProduk(Request $r,?string $id=null){
  $d=$r->validate(['nama'=>'required|string|max:150','kategori_id'=>'nullable|uuid|exists:kategori_katalog,id','deskripsi'=>'nullable|string|max:10000','gambar'=>'nullable|url:http,https|max:2048','harga_diskon'=>'nullable|integer|min:1|max:100000000','berat_gram'=>'required|integer|min:1|max:100000','aktif'=>'required|boolean']);
  if($id){if(!DB::table('produk_katalog')->where('id',$id)->exists())return Problem::tidakDitemukan($r,'Produk tidak ditemukan','Produk tidak ditemukan.');DB::table('produk_katalog')->where('id',$id)->update($d+['updated_at'=>now()]);}else{$id=(string)Str::uuid();DB::table('produk_katalog')->insert($d+['id'=>$id,'created_at'=>now(),'updated_at'=>now()]);}return response()->json(['id'=>$id]);
 }
 public function hapusProduk(Request $r,string $id){if(!DB::table('produk_katalog')->where('id',$id)->delete())return Problem::tidakDitemukan($r,'Produk tidak ditemukan','Produk tidak ditemukan.');return response()->json(['id'=>$id]);}

 public function simpanVarian(Request $r,string $id){
  $r->merge([
   'ukuran' => strtoupper(trim((string)$r->input('ukuran'))),
   'warna' => trim((string)$r->input('warna')),
  ]);

  $d = $r->validate([
   'ukuran' => 'required|string|max:30',
   'warna' => 'required|string|max:50',
   'harga' => 'required|integer|min:1|max:100000000',
   'stok' => 'required|integer|min:0|max:1000000',
   'barang_id' => 'prohibited',
  ]);

  return DB::transaction(function() use ($r,$id,$d){
   $produk = DB::table('produk_katalog')
    ->where('id',$id)
    ->lockForUpdate()
    ->first();

   if (!$produk) {
    return Problem::tidakDitemukan(
     $r,
     'Produk tidak ditemukan',
     'Produk tidak ditemukan.'
    );
   }

   $ganda = DB::table('varian_katalog')
    ->where('produk_id',$id)
    ->whereRaw('LOWER(ukuran) = LOWER(?)',[$d['ukuran']])
    ->whereRaw('LOWER(warna) = LOWER(?)',[$d['warna']])
    ->exists();

   if ($ganda) {
    return Problem::konflik(
     $r,
     'varian-ganda',
     'Varian sudah ada',
     'Ukuran dan warna sudah digunakan.'
    );
   }

   $barangId = (string) Str::uuid();
   $varianId = (string) Str::uuid();

   DB::table('barang')->insert([
    'id' => $barangId,
    'nama' => $produk->nama.' '.$d['ukuran'].'/'.$d['warna'],
    'harga' => $d['harga'],
    'stok' => $d['stok'],
    'created_at' => now(),
    'updated_at' => now(),
   ]);

   DB::table('varian_katalog')->insert([
    'id' => $varianId,
    'produk_id' => $id,
    'barang_id' => $barangId,
    'ukuran' => $d['ukuran'],
    'warna' => $d['warna'],
    'created_at' => now(),
    'updated_at' => now(),
   ]);

   return response()->json([
    'id' => $varianId,
    'barang_id' => $barangId,
   ],201);
  });
 }
 public function simpanKonten(Request $r){$rules=array_fill_keys(self::KONTEN,'nullable|string|max:10000');$rules['wa']='nullable|regex:/^[0-9]{8,16}$/';$rules['flash_sale']='nullable|date';$d=$r->validate($rules);foreach($d as $k=>$v)DB::table('konten_toko')->updateOrInsert(['kunci'=>$k],['nilai'=>$v]);return $this->konten();}
}
