<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
  Schema::table('kategori_katalog',fn(Blueprint $t)=>$t->string('gambar',2048)->nullable());
  Schema::table('varian_katalog',function(Blueprint $t){$t->boolean('aktif')->default(false);$t->boolean('mandiri')->default(false);$t->string('kode_warna',7)->default('#222222');});
  Schema::create('gambar_katalog',function(Blueprint $t){$t->uuid('id')->primary();$t->string('mime',30);$t->text('isi');});
  // Hanya dua SKU baru yang telah diverifikasi dari hasil Tinker.
  foreach(['4f379b5a-b015-4763-a016-d391d80d989a'=>'Jacket XS/Hitam','b3cbe469-47fa-4451-8d29-0917f2e2b73b'=>'Celana Kulot M/Hitam'] as $id=>$nama){
   if(DB::table('barang')->where('id',$id)->where('nama',$nama)->exists()) DB::table('varian_katalog')->where('barang_id',$id)->update(['aktif'=>true,'mandiri'=>true]);
  }
 }
 public function down(): void {Schema::dropIfExists('gambar_katalog');Schema::table('varian_katalog',fn(Blueprint $t)=>$t->dropColumn(['aktif','mandiri','kode_warna']));Schema::table('kategori_katalog',fn(Blueprint $t)=>$t->dropColumn('gambar'));}
};
