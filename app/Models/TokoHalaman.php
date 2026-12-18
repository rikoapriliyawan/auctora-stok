<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class TokoHalaman extends Model
{
    use HasUuids;

    protected $table = 'toko_halaman';
    protected $guarded = [];
}
