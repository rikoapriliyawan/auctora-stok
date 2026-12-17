<?php
namespace App\Http\Controllers;
use App\Support\Problem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class KatalogController extends Controller {
 private const KONTEN=['brand','wa','hero','promo','flash_sale','tentang','cara_belanja','tentang_html','cara_belanja_html','seo_title','seo_description','banner_gambar'];
 public function index(Request $r){
  $d=$r->validate(['q'=>'nullable|string|max:100','kategori'=>'nullable|uuid']);
  $q=DB::table('produk_katalog')->where('aktif',true);
  if(!empty($d['q'])) $q->whereRaw('LOWER(nama) LIKE ?', ['%'.mb_strtolower($d['q']).'%']);
  if(!empty($d['kategori'])) $q->where('kategori_id',$d['kategori']);
  $produk=$q->orderBy('nama')->limit(200)->get();
  $v=DB::table('varian_katalog as v')->join('barang as b','b.id','=','v.barang_id')->whereIn('v.produk_id',$produk->pluck('id'))->where('v.aktif',true)->where('v.mandiri',true)->get(['v.id','v.produk_id','v.barang_id','v.ukuran','v.warna','v.kode_warna','b.harga','b.stok'])->groupBy('produk_id');
  foreach($produk as $p){$p->varian=$v->get($p->id,collect());$p->total_stok=$p->varian->sum('stok'); foreach($p->varian as $i){$i->harga_jual=$p->harga_diskon!==null?min((int)$p->harga_diskon,(int)$i->harga):(int)$i->harga;}}
  return response()->json(['data'=>$produk]);
 }
 public function kategori(){return response()->json(['data'=>DB::table('kategori_katalog')->orderBy('nama')->get()]);}
 public function konten(){return response()->json(['data'=>DB::table('konten_toko')->pluck('nilai','kunci')]);}
 public function admin(){return response()->json(['data'=>['produk'=>DB::table('produk_katalog')->orderBy('nama')->get(),'kategori'=>DB::table('kategori_katalog')->orderBy('nama')->get(),'varian'=>DB::table('varian_katalog')->get(),'barang'=>DB::table('barang')->orderBy('nama')->get(),'konten'=>DB::table('konten_toko')->pluck('nilai','kunci')]]);}
 public function simpanKategori(Request $r,?string $id=null){
  $d=$r->validate(['nama'=>['required','string','max:100',\Illuminate\Validation\Rule::unique('kategori_katalog','nama')->ignore($id)],'gambar_id'=>'nullable|uuid|exists:gambar_katalog,id']);
  if($id&&!DB::table('kategori_katalog')->where('id',$id)->exists())return Problem::tidakDitemukan($r,'Kategori tidak ditemukan','Kategori tidak ditemukan.');
  if(!empty($d['gambar_id']))$d['gambar']='/toko/gambar/'.$d['gambar_id'];unset($d['gambar_id']);
  if($id)DB::table('kategori_katalog')->where('id',$id)->update($d+['updated_at'=>now()]);else{$id=(string)Str::uuid();DB::table('kategori_katalog')->insert($d+['id'=>$id,'created_at'=>now(),'updated_at'=>now()]);}return response()->json(['id'=>$id]);
 }
 public function hapusKategori(Request $r,string $id){if(DB::table('produk_katalog')->where('kategori_id',$id)->exists())return Problem::konflik($r,'kategori-dipakai','Kategori digunakan','Pindahkan produk ke kategori lain dahulu.');if(!DB::table('kategori_katalog')->where('id',$id)->delete())return Problem::tidakDitemukan($r,'Kategori tidak ditemukan','Kategori tidak ditemukan.');return response()->json(['id'=>$id]);}
 public function unggah(Request $r){
  $d=$r->validate(['isi'=>'required|string|max:2800000']);$raw=base64_decode($d['isi'],true);$info=$raw===false?false:@getimagesizefromstring($raw);
  if(!$info||strlen($raw)>2097152||!in_array($info['mime'],['image/jpeg','image/png','image/webp'],true)||$info[0]>5000||$info[1]>5000)return Problem::buat($r,'gambar-invalid','Gambar tidak valid',422,'Gunakan JPG, PNG atau WEBP maksimal 2 MB dan 5000 piksel per sisi.');
  $id=(string)Str::uuid();DB::table('gambar_katalog')->insert(['id'=>$id,'mime'=>$info['mime'],'isi'=>base64_encode($raw)]);return response()->json(['id'=>$id],201);
 }
 public function gambar(string $id){$g=DB::table('gambar_katalog')->where('id',$id)->first();abort_unless($g,404);return response(base64_decode($g->isi),200,['Content-Type'=>$g->mime,'X-Content-Type-Options'=>'nosniff','Cache-Control'=>'public, max-age=86400']);}
 public function simpanProduk(Request $r,?string $id=null){
  $d=$r->validate(['nama'=>'required|string|max:150','kategori_id'=>'nullable|uuid|exists:kategori_katalog,id','deskripsi'=>'nullable|string|max:10000','gambar'=>'nullable|url:http,https|max:2048','gambar_id'=>'nullable|uuid|exists:gambar_katalog,id','harga_diskon'=>'nullable|integer|min:1|max:100000000','berat_gram'=>'required|integer|min:1|max:100000','aktif'=>'required|boolean']);
  if(!empty($d['gambar_id']))$d['gambar']='/toko/gambar/'.$d['gambar_id'];unset($d['gambar_id']);
  if($id&&!empty($d['harga_diskon'])){ $min=DB::table('varian_katalog as v')->join('barang as b','b.id','=','v.barang_id')->where('v.produk_id',$id)->min('b.harga');if($min!==null&&$d['harga_diskon']>$min)return Problem::konflik($r,'diskon-invalid','Harga diskon tidak valid','Harga diskon tidak boleh melebihi harga normal varian terendah.'); }
  if($id){if(!DB::table('produk_katalog')->where('id',$id)->exists())return Problem::tidakDitemukan($r,'Produk tidak ditemukan','Produk tidak ditemukan.');DB::table('produk_katalog')->where('id',$id)->update($d+['updated_at'=>now()]);}else{$id=(string)Str::uuid();DB::table('produk_katalog')->insert($d+['id'=>$id,'created_at'=>now(),'updated_at'=>now()]);}return response()->json(['id'=>$id]);
 }
 public function hapusProduk(Request $r,string $id){if(!DB::table('produk_katalog')->where('id',$id)->update(['aktif'=>false,'updated_at'=>now()]))return Problem::tidakDitemukan($r,'Produk tidak ditemukan','Produk tidak ditemukan.');return response()->json(['id'=>$id]);}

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
   'kode_warna' => 'sometimes|regex:/^#[0-9a-fA-F]{6}$/',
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

   if($produk->harga_diskon!==null&&$produk->harga_diskon>$d['harga'])return Problem::konflik($r,'diskon-invalid','Harga diskon tidak valid','Harga normal tidak boleh lebih rendah dari harga diskon produk.');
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
    'nama' => mb_substr($produk->nama.' '.$d['ukuran'].'/'.$d['warna'],0,255),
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
    'aktif'=>true,'mandiri'=>true,'kode_warna'=>$d['kode_warna']??'#222222',
    'created_at' => now(),
    'updated_at' => now(),
   ]);

   return response()->json([
    'id' => $varianId,
    'barang_id' => $barangId,
   ],201);
  });
 }
 public function editVarian(Request $r,string $id){
  $d=$r->validate(['harga'=>'required|integer|min:1|max:100000000','stok'=>'required|integer|min:0|max:1000000','stok_sebelum'=>'required|integer|min:0','aktif'=>'required|boolean','kode_warna'=>'required|regex:/^#[0-9a-fA-F]{6}$/','barang_id'=>'prohibited']);
  return DB::transaction(function()use($r,$id,$d){
   $v=DB::table('varian_katalog')->where('id',$id)->lockForUpdate()->first();if(!$v)return Problem::tidakDitemukan($r,'Varian tidak ditemukan','Varian tidak ditemukan.');
   if(!$v->mandiri)return Problem::konflik($r,'varian-lama','Varian lama','Rekonsiliasi stok terlebih dahulu.');
   $b=DB::table('barang')->where('id',$v->barang_id)->lockForUpdate()->first();if(!$b||(int)$b->stok!==(int)$d['stok_sebelum'])return Problem::konflik($r,'stok-berubah','Stok berubah','Muat ulang halaman sebelum mengubah stok.');
   $diskon=DB::table('produk_katalog')->where('id',$v->produk_id)->value('harga_diskon');if($diskon!==null&&$diskon>$d['harga'])return Problem::konflik($r,'diskon-invalid','Harga diskon tidak valid','Harga normal tidak boleh lebih rendah dari harga diskon produk.');
   DB::table('barang')->where('id',$b->id)->update(['harga'=>$d['harga'],'stok'=>$d['stok'],'updated_at'=>now()]);
   DB::table('varian_katalog')->where('id',$id)->update(['aktif'=>$d['aktif'],'kode_warna'=>$d['kode_warna'],'updated_at'=>now()]);return response()->json(['id'=>$id]);
  },3);
 }
 public function rekonsiliasi(Request $r,string $id){
  $d=$r->validate(['jumlah'=>'required|integer|min:0|max:1000000','stok_sebelum'=>'required|integer|min:0','konfirmasi'=>'accepted']);
  return DB::transaction(function()use($r,$id,$d){
   $v=DB::table('varian_katalog')->where('id',$id)->lockForUpdate()->first();if(!$v)return Problem::tidakDitemukan($r,'Varian tidak ditemukan','Varian tidak ditemukan.');
   if($v->mandiri)return Problem::konflik($r,'sudah-mandiri','Varian sudah mandiri','Tidak boleh dipindah ulang.');
   $b=DB::table('barang')->where('id',$v->barang_id)->lockForUpdate()->first();$p=DB::table('produk_katalog')->where('id',$v->produk_id)->first();
   if(!$b||!$p||mb_strtolower(trim($b->nama))!==mb_strtolower(trim($p->nama)))return Problem::konflik($r,'barang-tidak-cocok','Barang tidak cocok','Perlu audit persediaan manual.');
   if((int)$b->stok!==(int)$d['stok_sebelum']||$b->stok<$d['jumlah'])return Problem::konflik($r,'stok-berubah','Stok berubah','Muat ulang halaman.');
   foreach(DB::table('alokasi_online')->whereNull('released_at')->pluck('item') as $items){foreach(json_decode($items,true)??[] as $item){if(($item['barang_id']??null)===$b->id)return Problem::konflik($r,'alokasi-aktif','Alokasi aktif','Barang masih mempunyai alokasi online yang belum dilepas.');}}
   $baru=(string)Str::uuid();DB::table('barang')->insert(['id'=>$baru,'nama'=>mb_substr($p->nama.' '.$v->ukuran.'/'.$v->warna,0,255),'harga'=>$b->harga,'stok'=>$d['jumlah'],'created_at'=>now(),'updated_at'=>now()]);
   DB::table('barang')->where('id',$b->id)->decrement('stok',$d['jumlah'],['updated_at'=>now()]);
   DB::table('varian_katalog')->where('id',$id)->update(['barang_id'=>$baru,'mandiri'=>true,'aktif'=>true,'updated_at'=>now()]);return response()->json(['id'=>$id,'barang_id'=>$baru]);
  },3);
 }
 public function simpanKonten(Request $r){$rules=array_fill_keys(self::KONTEN,'nullable|string|max:10000');$rules['seo_title']='nullable|string|max:70';$rules['seo_description']='nullable|string|max:160';$rules['wa']='nullable|regex:/^[0-9]{8,16}$/';$rules['flash_sale']='nullable|date';$rules['banner_gambar']=['nullable','string','regex:~^/toko/gambar/[0-9a-fA-F-]{36}$~'];$d=$r->validate($rules);if(!empty($d['banner_gambar'])){$id=basename($d['banner_gambar']);if(!Str::isUuid($id)||!DB::table('gambar_katalog')->where('id',$id)->exists())throw \Illuminate\Validation\ValidationException::withMessages(['banner_gambar'=>'Gambar banner tidak ditemukan.']);}foreach($d as $k=>$v)DB::table('konten_toko')->updateOrInsert(['kunci'=>$k],['nilai'=>$v]);return $this->konten();}
}
