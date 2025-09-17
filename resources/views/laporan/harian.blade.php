@extends('layouts.laporan', ['title' => 'Laporan Harian'])

@section('content')

<h1 class="text-center">Laporan Harian</h1>

<p>Tanggal : {{ date('d/m/Y', strtotime(request()->tanggal)) }}</p>

<table class="table table-bordered table-sm">
    <thead>
        <tr>
            <th>No</th>
            <th>No. Transaksi</th>
            <th>Nama Pelanggan</th>
            <th>Kasir</th>
            <th>Status</th>
            <th>Waktu</th>
            <th>Rincian Barang</th>
            <th>Total</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($penjualan as $key => $row)
        <tr class="{{ $row->status == 'batal' ? 'text-muted' : '' }}">
            <td>{{ $key + 1 }}</td>
            <td>{{ $row->nomor_transaksi }}</td>
            <td>{{ $row->nama_pelanggan ?? 'Pelanggan' }}</td>
            <td>{{ $row->nama_kasir }}</td>
            <td>
                @if($row->status == 'batal')
                    <span class="badge badge-danger">Batal</span>
                @else
                    <span class="badge badge-success">Selesai</span>
                @endif
            </td>
            <td>{{ date('H:i:s', strtotime($row->tanggal)) }}</td>
            <td>
                @if(isset($row->detilPenjualan) && count($row->detilPenjualan) > 0)
                    <div class="rincian-barang">
                        @foreach($row->detilPenjualan as $detail)
                            <div class="item-barang mb-1">
                                <small>
                                    <strong>{{ $detail->produk->nama_produk ?? 'Produk' }}</strong><br>
                                    {{ $detail->jumlah }} × Rp {{ number_format($detail->harga_produk, 0, ',', '.') }} 
                                    = Rp {{ number_format($detail->jumlah * $detail->harga_produk, 0, ',', '.') }}
                                </small>
                            </div>
                        @endforeach
                    </div>
                @else
                    <small class="text-muted">Detail tidak tersedia</small>
                @endif
            </td>
            <td>
                @if($row->status == 'batal')
                    0
                @else
                    {{ number_format($row->total, 0, ',', '.') }}
                @endif
            </td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <th colspan="7">Jumlah Total (Transaksi Berhasil)</th>
            <th>{{ number_format($totalHarian, 0, ',', '.') }}</th>
        </tr>
    </tfoot>
</table>

<div class="mt-3">
    <p><small class="text-muted">
        * Transaksi dengan status BATAL ditampilkan dengan warna abu-abu.<br>
        * Total hanya menghitung transaksi yang berhasil (tidak termasuk transaksi batal).<br>
        * Rincian barang menampilkan detail item yang dibeli beserta quantity dan harga.
    </small></p>
</div>

<style>
.rincian-barang {
    max-width: 250px;
    max-height: 120px;
    overflow-y: auto;
}
.item-barang {
    padding: 3px 6px;
    border-left: 3px solid #28a745;
    background-color: #f8f9fa;
    margin-bottom: 3px;
    border-radius: 3px;
}
.item-barang:last-child {
    margin-bottom: 0;
}
.table td {
    vertical-align: middle;
}
</style>

<h2 class="mt-5">Produk Terlaris Hari Ini</h2>

<table class="table table-bordered table-striped table-sm">
    <thead class="thead-light">
        <tr>
            <th>No</th>
            <th>Kode Produk</th>
            <th>Nama Produk</th>
            <th>Jumlah Terjual</th>
        </tr>
    </thead>
    <tbody>
        @forelse($produk_terlaris as $index => $produk)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $produk->kode_produk }}</td>
                <td>{{ $produk->nama_produk }}</td>
                <td>{{ $produk->total_terjual }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="text-center text-muted">
                    Tidak ada produk terjual hari ini
                </td>
            </tr>
        @endforelse
    </tbody>
</table>


@endsection
