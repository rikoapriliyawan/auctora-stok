<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gambar_produk', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('produk_id')->constrained('produk')->cascadeOnDelete();
            $t->string('nama');
            $t->string('warna', 30)->nullable();
            $t->unsignedInteger('urutan')->default(0);
            $t->timestamps();
            $t->index(['produk_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gambar_produk');
    }
};
