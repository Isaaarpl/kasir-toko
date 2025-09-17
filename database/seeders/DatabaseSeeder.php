<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Users
        \App\Models\User::create([
            'nama' => 'Administrator',
            'username' => 'admin',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);

        \App\Models\User::create([
            'nama' => 'Petugas',
            'username' => 'petugas',
            'role' => 'petugas',
            'password' => bcrypt('password'),
        ]);
        
        // Pelanggan
        \App\Models\Pelanggan::create([
            'nama' => 'Dodo Sidodo',
            'alamat' => 'Padaherang',
            'nomor_tlp' => '082288877766'
        ]);
       
        \App\Models\Pelanggan::create([
            'nama' => 'Hanifah',
            'alamat' => 'Kalipucang',
            'nomor_tlp' => '082288866677'
        ]);

        // Kategori
        \App\Models\Kategori::create([
            'nama_kategori' => 'Makanan',
        ]);

        \App\Models\Kategori::create([
            'nama_kategori' => 'Minuman',
        ]);

        // Produk dengan struktur harga yang benar
        \App\Models\Produk::create([
            'kategori_id' => 1,
            'kode_produk' => '1001',
            'nama_produk' => 'Chiki Taro',
            'harga_produk' => 4000,    // Harga beli/modal
            'harga_jual' => 5000,      // Harga jual sebelum diskon
            'diskon' => 0,             // Tidak ada diskon
            'harga' => 5000,           // Harga final (5000 - 0% = 5000)
        ]);

        \App\Models\Produk::create([
            'kategori_id' => 2,
            'kode_produk' => '1002',
            'nama_produk' => 'Le Mineral',
            'harga_produk' => 2500,    // Harga beli/modal
            'harga_jual' => 3500,      // Harga jual sebelum diskon
            'diskon' => 0,             // Tidak ada diskon
            'harga' => 3500,           // Harga final (3500 - 0% = 3500)
        ]);

        // Produk dengan diskon untuk contoh
        \App\Models\Produk::create([
            'kategori_id' => 1,
            'kode_produk' => '1003',
            'nama_produk' => 'Chitatos',
            'harga_produk' => 3500,    // Harga beli/modal
            'harga_jual' => 5000,      // Harga jual sebelum diskon
            'diskon' => 10,            // Diskon 10%
            'harga' => 4500,           // Harga final (5000 - 10% = 4500)
        ]);

        // Stok
        \App\Models\Stok::create([
            'produk_id' => 1,
            'nama_suplier' => 'Toko Haji Usman',
            'jumlah' => 250,
            'tanggal' => date('Y-m-d', strtotime('-1 week'))
        ]);

        \App\Models\Stok::create([
            'produk_id' => 2,
            'nama_suplier' => 'Agen Le Mineral',
            'jumlah' => 100,
            'tanggal' => date('Y-m-d', strtotime('-1 week'))
        ]);

        \App\Models\Stok::create([
            'produk_id' => 3,
            'nama_suplier' => 'Distributor Snack',
            'jumlah' => 150,
            'tanggal' => date('Y-m-d', strtotime('-1 week'))
        ]);

        // Update stok produk
        \App\Models\Produk::where('id', 1)->update(['stok' => 250]);
        \App\Models\Produk::where('id', 2)->update(['stok' => 100]);
        \App\Models\Produk::where('id', 3)->update(['stok' => 150]);

     
        // Update stok setelah penjualan
        \App\Models\Produk::where('id', 1)->decrement('stok', 3); // Terjual 3 (1+2)
        \App\Models\Produk::where('id', 2)->decrement('stok', 1); // Terjual 1
        \App\Models\Produk::where('id', 3)->decrement('stok', 1); // Terjual 1
    }
}