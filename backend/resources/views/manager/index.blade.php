<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Manajer - Kedai Kopi Senja</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-secondary">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">Manajer | Kedai Kopi Senja</a>
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm">Logout</button>
            </form>
        </div>
    </nav>

    <div class="container my-4">
        <h2>Panel Kontrol Manajer</h2>
        <p class="text-muted">Kelola inventaris bahan baku, pembelian stok, resep, HPP/margin, dan sinkronisasi supplier eksternal.</p>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <!-- Tombol Sinkronisasi Supplier API -->
        <div class="mb-4">
            <a href="/manager/supplier/sync" class="btn btn-success">🔄 Tarik Harga Terbaru dari Supplier API</a>
        </div>

        <div class="row">
            <!-- Kolom Kiri: Tabel Inventaris, Menu, Laporan, & Riwayat Log -->
            <div class="col-lg-8">
                <!-- Tabel Bahan Baku & Minimum Stok -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-dark text-white">Inventaris Bahan & Batas Minimum</div>
                    <div class="card-body">
                        <table class="table table-sm table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Nama Bahan</th>
                                    <th>Stok</th>
                                    <th>Satuan</th>
                                    <th>Min. Stok</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($ingredients as $ing)
                                <tr class="{{ $ing->stock <= $ing->minimum_stock ? 'table-danger' : '' }}">
                                    <td>{{ $ing->name }}</td>
                                    <td>{{ $ing->stock }}</td>
                                    <td>{{ $ing->unit }}</td>
                                    <td>{{ $ing->minimum_stock }}</td>
                                    <td>
                                        <!-- Form Update Minimum Stok -->
                                        <form action="{{ url('/manager/ingredients/' . $ing->id . '/minimum-stock') }}" method="POST" class="d-flex gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <input type="number" step="0.01" name="minimum_stock" value="{{ $ing->minimum_stock }}" class="form-control form-control-sm" style="width: 80px;" required>
                                            <button type="submit" class="btn btn-outline-dark btn-sm">Set</button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Belum ada data bahan baku.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Laporan: Daftar Bahan Menipis -->
                <div class="card shadow-sm mb-4 border-danger">
                    <div class="card-header bg-danger text-white">⚠️ Laporan Daftar Bahan Menipis</div>
                    <div class="card-body">
                        <table class="table table-sm table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Nama Bahan</th>
                                    <th>Stok Saat Ini</th>
                                    <th>Batas Minimum</th>
                                    <th>Satuan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($lowStockIngredients ?? [] as $low)
                                <tr class="table-danger">
                                    <td>{{ $low->name }}</td>
                                    <td><strong>{{ $low->stock }}</strong></td>
                                    <td>{{ $low->minimum_stock }}</td>
                                    <td>{{ $low->unit }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted">Aman! Tidak ada bahan yang menipis di bawah batas minimum.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tabel Menu, HPP, & Margin -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-dark text-white">Daftar Menu, HPP, & Margin Keuntungan</div>
                    <div class="card-body">
                        <table class="table table-sm table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Nama Menu</th>
                                    <th>Harga Jual</th>
                                    <th>HPP</th>
                                    <th>Margin (%)</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($menus ?? [] as $menu)
                                <tr>
                                    <td>{{ $menu->name }}</td>
                                    <td>Rp {{ number_format($menu->price, 0, ',', '.') }}</td>
                                    <td>Rp {{ number_format($menu->calculateHpp(), 0, ',', '.') }}</td>
                                    <td>{{ number_format($menu->calculateMarginPercentage(), 1) }}%</td>
                                    <td>
                                        <!-- Form Toggle Status Menu -->
                                        <form action="{{ url('/manager/menus/' . $menu->id . '/toggle-status') }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm {{ $menu->is_active ? 'btn-success' : 'btn-secondary' }}">
                                                {{ $menu->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Belum ada data menu.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Laporan: Rekapitulasi Penjualan per Menu -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-success text-white">📊 Laporan Penjualan per Menu</div>
                    <div class="card-body">
                        <table class="table table-sm table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Nama Menu</th>
                                    <th>Total Porsi Terjual</th>
                                    <th>Total Pendapatan Kotor</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($salesReport ?? [] as $sale)
                                <tr>
                                    <td>{{ $sale->menu->name ?? 'Menu Dihapus' }}</td>
                                    <td>{{ $sale->total_qty }} porsi</td>
                                    <td>Rp {{ number_format($sale->total_revenue, 0, ',', '.') }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted">Belum ada transaksi penjualan yang tercatat.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Riwayat Pembelian Stok Masuk -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">Riwayat Log Pembelian Stok Masuk</div>
                    <div class="card-body">
                        <table class="table table-sm table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Tanggal Beli</th>
                                    <th>Bahan</th>
                                    <th>Jumlah</th>
                                    <th>Dicatat Oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($stockPurchases ?? [] as $purchase)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($purchase->purchase_date)->format('d/m/Y') }}</td>
                                    <td>{{ $purchase->ingredient->name ?? '-' }}</td>
                                    <td>{{ $purchase->amount }} {{ $purchase->ingredient->unit ?? '' }}</td>
                                    <td>{{ $purchase->user->name ?? '-' }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted">Belum ada riwayat pembelian stok.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Riwayat Penyesuaian Stok / Opname Fisik -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-secondary text-white">Riwayat Penyesuaian Stok / Opname Fisik</div>
                    <div class="card-body">
                        <table class="table table-sm table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Bahan</th>
                                    <th>Jenis</th>
                                    <th>Jumlah</th>
                                    <th>Alasan</th>
                                    <th>Oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($stockAdjustments ?? [] as $adj)
                                <tr>
                                    <td>{{ $adj->created_at->format('d/m/Y H:i') }}</td>
                                    <td>{{ $adj->ingredient->name ?? '-' }}</td>
                                    <td>
                                        <span class="badge {{ $adj->type === 'Tambah' ? 'bg-success' : 'bg-danger' }}">
                                            {{ $adj->type }}
                                        </span>
                                    </td>
                                    <td>{{ $adj->amount }} {{ $adj->ingredient->unit ?? '' }}</td>
                                    <td>{{ $adj->reason }}</td>
                                    <td>{{ $adj->user->name ?? '-' }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted">Belum ada riwayat penyesuaian stok.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Form Pembelian & Form Penyesuaian Stok -->
            <div class="col-lg-4">
                <!-- Form Pencatatan Pembelian Stok Masuk -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">Catat Pembelian Stok Masuk</div>
                    <div class="card-body">
                        <form action="{{ url('/manager/stock-purchases') }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Pilih Bahan</label>
                                <select name="ingredient_id" class="form-select" required>
                                    <option value="">-- Pilih Bahan --</option>
                                    @foreach($ingredients as $ing)
                                        <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Jumlah Pembelian</label>
                                <input type="number" step="0.01" name="amount" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Tanggal Pembelian</label>
                                <input type="date" name="purchase_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Simpan Pembelian</button>
                        </form>
                    </div>
                </div>

                <!-- Form Penyesuaian Stok / Opname Fisik -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-warning text-dark">Form Penyesuaian Stok (Opname)</div>
                    <div class="card-body">
                        <form action="{{ url('/manager/stock-adjustments') }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Pilih Bahan</label>
                                <select name="ingredient_id" class="form-select" required>
                                    <option value="">-- Pilih Bahan --</option>
                                    @foreach($ingredients as $ing)
                                        <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Jenis Penyesuaian</label>
                                <select name="type" class="form-select" required>
                                    <option value="Tambah">Tambah Stok (Kelebihan/Koreksi)</option>
                                    <option value="Kurang">Kurangi Stok (Rusak/Basi/Tumpah)</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Jumlah Penyesuaian</label>
                                <input type="number" step="0.01" name="amount" class="form-control" placeholder="Contoh: 50" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Alasan Penyesuaian</label>
                                <textarea name="reason" class="form-control" rows="2" placeholder="Contoh: Susu basi / Opname fisik" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-warning text-dark w-100 fw-bold">Simpan Penyesuaian</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>