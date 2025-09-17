<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DetilPenjualan;
use App\Models\Pelanggan;
use App\Models\Penjualan;
use App\Models\Produk;
use App\Models\User;
use Jackiedo\Cart\Facades\Cart;
use Illuminate\Support\Facades\DB;

class TransaksiController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->search;

        $penjualans = DB::table('penjualans')
            ->leftJoin('pelanggans', 'pelanggans.id', '=', 'penjualans.pelanggan_id')
            ->join('users', 'users.id', '=', 'penjualans.user_id')
            ->select(
                'penjualans.*',
                DB::raw('COALESCE(pelanggans.nama, "Pelanggan") as nama_pelanggan'),
                'users.nama as nama_kasir'
            )
            ->when($search, function ($query, $search) {
                $query->where('penjualans.nomor_transaksi', 'like', "%{$search}%");
            })
            ->orderByDesc('penjualans.tanggal')
            ->paginate(10);

        return view('transaksi.index', compact('penjualans'));
    }

    public function create(Request $request)
    {
        return view('transaksi.create', [
            'nama_kasir' => $request->user()->nama,
            'tanggal' => date('d F Y')
        ]);
    }

   public function getProduk($id)
{
    $produk = Produk::findOrFail($id);

    return response()->json([
        'id' => $produk->id,
        'nama' => $produk->nama_produk,
        'harga' => $produk->harga, // Gunakan harga final (setelah diskon)
        'harga_jual' => $produk->harga_jual, // Harga jual sebelum diskon
        'diskon' => $produk->diskon,
        'stok' => $produk->stok,
    ]);
}

    // Tambahkan method ini untuk store transaksi yang sudah diperbaiki
    public function store(Request $request)
{
    // Bersihkan titik pada input cash sebelum validasi
    $request->merge([
        'cash' => str_replace('.', '', $request->cash)
    ]);

    // Ambil total dari keranjang
    $user = $request->user();
    $cart = Cart::name($user->id);
    $cartDetails = $cart->getDetails();
    $total = $cartDetails->get('total');

    // Validasi input
    $request->validate([
        'pelanggan_id' => ['nullable', 'exists:pelanggans,id'],
        'cash' => [
            'required',
            'numeric',
            function ($attribute, $value, $fail) use ($total) {
                if ($value < $total) {
                    $fail("Jumlah Cas yang di berikan kurang dari total yang seharusnya di bayar");
                }
            },
        ],
    ], [
        'cash.required' => 'Masukkan jumlah uang cash.',
        'cash.numeric'  => 'Cash harus berupa angka.',
    ]);

    $user = $request->user();
    $lastPenjualan = Penjualan::orderBy('id', 'desc')->first();
    $cart = Cart::name($user->id);
    $cartDetails = $cart->getDetails();

    $total = $cartDetails->get('total');
    $pajak = $cartDetails->get('tax_amount');

    // Hitung subtotal manual
    $allItems = $cartDetails->get('items');
    $subtotal = 0;
    foreach ($allItems as $item) {
        $subtotal += $item->price * $item->quantity;
    }

    // Validasi cash
    if ($request->cash < $total) {
        return redirect()->back()
            ->withErrors(['cash' => 'Cash kurang dari total yang harus dibayar.'])
            ->withInput();
    }

    // Validasi stok
    foreach ($allItems as $item) {
        $produk = Produk::find($item->id);
        if (!$produk) {
            return redirect()->back()->withErrors(['produk' => "Produk dengan ID {$item->id} tidak ditemukan."]);
        }
        if ($produk->stok < $item->quantity) {
            return redirect()->back()
                ->withErrors(['stok' => "Stok produk {$produk->nama_produk} tidak mencukupi."])
                ->withInput();
        }
    }

    $kembalian = $request->cash - $total;

    $no = $lastPenjualan ? $lastPenjualan->id + 1 : 1;
    $no = sprintf("%04d", $no);

    $pelangganId = $request->pelanggan_id ?? $cart->getExtraInfo('pelanggan.id');

    // Simpan transaksi
    $penjualan = Penjualan::create([
        'user_id' => $user->id,
        'pelanggan_id' => $pelangganId,
        'nomor_transaksi' => date('Ymd') . $no,
        'tanggal' => date('Y-m-d H:i:s'),
        'total' => $total,
        'tunai' => $request->cash,
        'kembalian' => $kembalian,
        'pajak' => $pajak,
        'subtotal' => $subtotal
    ]);

    // Simpan detil penjualan + kurangi stok
    foreach ($allItems as $item) {
        $produk = Produk::find($item->id);
        
        DetilPenjualan::create([
            'penjualan_id' => $penjualan->id,
            'produk_id' => $item->id,
            'harga_produk' => $item->price, // Gunakan harga final (setelah diskon)
            'jumlah' => $item->quantity,
            'subtotal' => $item->price * $item->quantity
        ]);

        // Kurangi stok
        $produk->stok -= $item->quantity;
        $produk->save();
    }

    $cart->destroy();

    return redirect()->route('transaksi.show', ['transaksi' => $penjualan->id]);
}


    public function show(Request $request, Penjualan $transaksi)
    {
        $pelanggan = Pelanggan::find($transaksi->pelanggan_id);
        $user = User::find($transaksi->user_id);
        $detilPenjualan = DetilPenjualan::join('produks', 'produks.id', 'detil_penjualans.produk_id')
            ->select('detil_penjualans.*', 'produks.nama_produk')
            ->where('penjualan_id', $transaksi->id)->get();

        return view('transaksi.invoice', [
            'penjualan' => $transaksi,
            'pelanggan' => $pelanggan,
            'user' => $user,
            'detilPenjualan' => $detilPenjualan,
        ]);
    }

   public function cetak(Penjualan $transaksi)
{
    $pelanggan = Pelanggan::find($transaksi->pelanggan_id);
    $user = User::find($transaksi->user_id);
    $detilPenjualan = DetilPenjualan::join('produks', 'produks.id', 'detil_penjualans.produk_id')
        ->select('detil_penjualans.*', 'nama_produk')
        ->where('penjualan_id', $transaksi->id)->get();

    return view('transaksi.cetak', [
        'penjualan' => $transaksi,
        'pelanggan' => $pelanggan ? $pelanggan : (object)['nama' => 'Pelanggan'],
        'user' => $user,
        'detilPenjualan' => $detilPenjualan
    ]);
}

    public function destroy(Request $request, Penjualan $transaksi)
    {
        $transaksi->update([
            'status' => 'batal'
        ]);

        return back()->with('destroy', 'success');
    }

    public function produk(Request $request)
    {
        $search = $request->search;
        $produks = Produk::select('id', 'kode_produk', 'nama_produk')
            ->when($search, function ($q, $search) {
                return $q->where('nama_produk', 'like', "%{$search}%");
            })
            ->orderBy('nama_produk')
            ->take(15)
            ->get();

        return response()->json($produks);
    }
    public function pelanggan(Request $request)
    {
        $search = $request->search;
        $pelanggans = Pelanggan::select('id', 'nama')
            ->when($search, function ($q, $search) {
                return $q->where('nama', 'like', "%{$search}%");
            })
            ->orderBy('nama')
            ->take(15)
            ->get();

        return response()->json($pelanggans);
    }

    public function addPelanggan(Request $request)
    {
        $request->validate([
            'id' => ['required', 'exists:pelanggans']
        ]);

        $pelanggan = Pelanggan::find($request->id);
        $cart = Cart::name($request->user()->id);

        $cart->setExtraInfo([
            'pelanggan' => [
                'id' => $pelanggan->id,
                'nama' => $pelanggan->nama
            ]
        ]);

        return response()->json(['message' => 'Berhasil.']);
    }
}
