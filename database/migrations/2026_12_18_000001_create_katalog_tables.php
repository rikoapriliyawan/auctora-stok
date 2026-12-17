<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('kategori_katalog', function(Blueprint $t){$t->uuid('id')->primary();$t->string('nama')->unique();$t->timestamps();});
  Schema::create('produk_katalog', function(Blueprint $t){$t->uuid('id')->primary();$t->foreignUuid('kategori_id')->nullable()->constrained('kategori_katalog')->nullOnDelete();$t->string('nama');$t->text('deskripsi')->nullable();$t->string('gambar',2048)->nullable();$t->unsignedInteger('harga_diskon')->nullable();$t->unsignedInteger('berat_gram')->default(250);$t->boolean('aktif')->default(true);$t->timestamps();});
  Schema::create('varian_katalog', function(Blueprint $t){$t->uuid('id')->primary();$t->foreignUuid('produk_id')->constrained('produk_katalog')->cascadeOnDelete();$t->foreignUuid('barang_id')->unique()->constrained('barang')->restrictOnDelete();$t->string('ukuran',30);$t->string('warna',50);$t->unique(['produk_id','ukuran','warna']);$t->timestamps();});
  Schema::create('konten_toko', function(Blueprint $t){$t->string('kunci')->primary();$t->text('nilai')->nullable();});
 }
 public function down(): void {foreach(['konten_toko','varian_katalog','produk_katalog','kategori_katalog'] as $t) Schema::dropIfExists($t);}
};
