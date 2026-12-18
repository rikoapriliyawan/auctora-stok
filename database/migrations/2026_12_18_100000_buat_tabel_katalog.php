<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('nama');
            $t->string('slug')->unique();
            $t->string('gambar')->nullable();
            $t->timestamps();
        });

        Schema::create('produk', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('kategori_id')->nullable()->constrained('kategori')->nullOnDelete();
            $t->string('nama');
            $t->text('deskripsi')->nullable();
            $t->unsignedBigInteger('harga');
            $t->unsignedBigInteger('harga_diskon')->nullable();
            $t->unsignedInteger('berat_gram')->default(500);
            $t->string('gambar')->nullable();
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });

        Schema::create('varian_produk', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('produk_id')->constrained('produk')->cascadeOnDelete();
            $t->string('ukuran');
            $t->string('warna');
            $t->string('kode_warna', 7)->default('#000000');
            $t->unsignedInteger('stok')->default(0);
            $t->timestamps();
            $t->unique(['produk_id', 'ukuran', 'warna']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('varian_produk');
        Schema::dropIfExists('produk');
        Schema::dropIfExists('kategori');
    }
};
