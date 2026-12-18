<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kategori extends Model
{
    use HasUuids;

    protected $table = 'kategori';
    protected $guarded = [];

    public function produk(): HasMany
    {
        return $this->hasMany(Produk::class, 'kategori_id');
    }

    public function getGambarUrlAttribute(): ?string
    {
        return $this->gambar ? rtrim((string) config('toko.public_url'), '/').'/api/v1/katalog/gambar/'.$this->gambar : null;
    }
}
