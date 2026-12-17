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
  $d=$r->validate(['barang_id'=>'required|uuid|exists:barang,id|unique:varian_katalog,barang_id','ukuran'=>'required|string|max:30','warna'=>'required|string|max:50']);
  if(!DB::table('produk_katalog')->where('id',$id)->exists())return Problem::tidakDitemukan($r,'Produk tidak ditemukan','Produk tidak ditemukan.');
  if(DB::table('varian_katalog')->where('produk_id',$id)->where('ukuran',$d['ukuran'])->where('warna',$d['warna'])->exists())return Problem::konflik($r,'varian-ganda','Varian sudah ada','Ukuran dan warna sudah digunakan.');
  $v=(string)Str::uuid();DB::table('varian_katalog')->insert($d+['id'=>$v,'produk_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);return response()->json(['id'=>$v],201);
 }
 public function simpanKonten(Request $r){$rules=array_fill_keys(self::KONTEN,'nullable|string|max:10000');$rules['wa']='nullable|regex:/^[0-9]{8,16}$/';$rules['flash_sale']='nullable|date';$d=$r->validate($rules);foreach($d as $k=>$v)DB::table('konten_toko')->updateOrInsert(['kunci'=>$k],['nilai'=>$v]);return $this->konten();}
}
