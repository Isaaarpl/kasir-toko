<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class produk extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'kategori_id',
        'kode_produk',
        'nama_produk',
        'harga',           // Harga final setelah diskon (untuk transaksi)
        'harga_produk',    // Harga modal/beli
        'harga_jual',      // Harga jual sebelum diskon
        'diskon',          // Persentase diskon
        'stok',
    ];

    // Relasi ke tabel stok
    public function stoks()
    {
        return $this->hasMany(Stok::class, 'produk_id');
    }
    
    // Accessor untuk mendapatkan harga final
    public function getHargaFinalAttribute()
    {
        return $this->harga_jual - ($this->harga_jual * $this->diskon / 100);
    }
    
    // Accessor untuk mendapatkan keuntungan per unit
    public function getKeuntunganAttribute()
    {
        return $this->getHargaFinalAttribute() - $this->harga_produk;
    }
}