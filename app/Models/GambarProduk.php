<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class GambarProduk extends Model
{
    use HasUuids;

    protected $table = 'gambar_produk';
    protected $guarded = [];

    public function getUrlAttribute(): string
    {
        return rtrim((string) config('toko.public_url'), '/').'/api/v1/katalog/gambar/'.$this->nama;
    }
}
