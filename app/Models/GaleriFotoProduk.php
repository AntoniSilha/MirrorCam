<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GaleriFotoProduk extends Model
{
    protected $table = 'galeri_foto_produks';

    protected $primaryKey = 'id_foto';

    protected $guarded = [];

    /**
     * Foto disimpan sebagai path relatif (mis. "produk/abc.jpg") agar tidak
     * terikat domain saat upload. Accessor ini mengubahnya menjadi URL publik.
     */
    public function getUrlFotoProdukAttribute(?string $value): string
    {
        if (! $value) {
            return '';
        }

        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            return $value;
        }

        return asset('storage/'.ltrim($value, '/'));
    }
}
