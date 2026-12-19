<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Produk extends Model
{
    use HasUuids;

    protected $table = 'produk';
    protected $guarded = [];
    protected $casts = ['aktif' => 'boolean'];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function varian(): HasMany
    {
        return $this->hasMany(VarianProduk::class, 'produk_id');
    }

    public function galeri(): HasMany
    {
        return $this->hasMany(GambarProduk::class, 'produk_id')->orderBy('urutan');
    }

    public function getGambarUrlAttribute(): ?string
    {
        return $this->gambar ? rtrim((string) config('toko.public_url'), '/').'/api/v1/katalog/gambar/'.$this->gambar : null;
    }
}
