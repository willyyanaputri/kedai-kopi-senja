<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Manajer - Kedai Kopi Senja</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar-coffee {
            background-color: #2c1e1a !important;
        }
        .card {
            border: none;
            border-radius: 0.75rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            margin-bottom: 1.5rem;
        }
        .card-header {
            background-color: #fff;
            border-bottom: 1px solid rgba(0,0,0,.05);
            font-weight: 600;
            padding: 1rem 1.25rem;
            border-top-left-radius: 0.75rem !important;
            border-top-right-radius: 0.75rem !important;
        }
        .nav-tabs .nav-link {
            color: #495057;
            font-weight: 600;
            border: none;
            border-bottom: 3px solid transparent;
            padding: 0.75rem 1.25rem;
            transition: all 0.2s ease-in-out;
        }
        .nav-tabs .nav-link:hover {
            color: #3b2314;
            border-color: transparent;
        }
        .nav-tabs .nav-link.active {
            color: #3b2314;
            background-color: transparent;
            border-bottom-color: #3b2314;
        }
        .table tr {
            vertical-align: middle;
        }
    </style>
</head>
<body>
    <!-- Navbar Modern -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-coffee shadow-sm py-3">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold" href="#">
                <i class="bi bi-cup-hot-fill text-warning me-2"></i>Kedai Kopi Senja <span class="badge bg-light text-dark ms-2 fs-6">Manajer</span>
            </a>
            <div class="d-flex align-items-center gap-2">
                <!-- Tombol Ganti Password -->
                <button type="button" class="btn btn-outline-light btn-sm px-3 rounded-pill" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                    <i class="bi bi-key me-1"></i> Ganti Password
                </button>
                <form action="{{ route('logout') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm px-3 rounded-pill">
                        <i class="bi bi-box-arrow-right me-1"></i> Logout
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 my-4">
        <!-- Header Halaman -->
        <div class="row mb-4 align-items-center">
            <div class="col-md-8">
                <h2 class="fw-bold text-dark mb-1">Panel Kontrol Manajer</h2>
                <p class="text-muted mb-0">Kelola inventaris bahan baku, pembelian stok, resep, HPP/margin, dan sinkronisasi supplier eksternal.</p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <a href="/manager/supplier/sync" class="btn btn-success shadow-sm px-3">
                    <i class="bi bi-arrow-repeat me-1"></i> Tarik Harga Supplier API
                </a>
            </div>
        </div>

        <!-- Notifikasi Flash Message -->
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm border-0" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> Terdapat kesalahan input data. Periksa kembali form Anda.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- NAVIGASI TAB UTAMA -->
        <ul class="nav nav-tabs mb-4 border-bottom" id="managerTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="inventory-tab" data-bs-toggle="tab" data-bs-target="#inventory-pane" type="button" role="tab">
                    <i class="bi bi-boxes me-1"></i> Inventaris & Stok Menipis
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="menu-tab" data-bs-toggle="tab" data-bs-target="#menu-pane" type="button" role="tab">
                    <i class="bi bi-journal-text me-1"></i> Menu, HPP, & Margin
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="reports-tab" data-bs-toggle="tab" data-bs-target="#reports-pane" type="button" role="tab">
                    <i class="bi bi-bar-chart-fill me-1"></i> Laporan Penjualan
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="history-tab" data-bs-toggle="tab" data-bs-target="#history-pane" type="button" role="tab">
                    <i class="bi bi-clock-history me-1"></i> Riwayat & Log Stok
                </button>
            </li>
        </ul>

        <!-- KONTEN TAB UTAMA -->
        <div class="tab-content" id="managerTabContent">
            
            <!-- 1. TAB INVENTARIS & STOK MENIPIS -->
            <div class="tab-pane fade show active" id="inventory-pane" role="tabpanel" aria-labelledby="inventory-tab">
                <div class="row">
                    <div class="col-lg-8">
                        <!-- Tabel Bahan Baku & Minimum Stok -->
                        <div class="card shadow-sm">
                            <div class="card-header bg-white text-dark d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-boxes text-primary me-2 fs-5"></i>
                                    <span>Inventaris Bahan & Batas Minimum</span>
                                </div>
                                <button type="button" class="btn btn-sm btn-dark" data-bs-toggle="modal" data-bs-target="#addIngredientModal">
                                    <i class="bi bi-plus-lg me-1"></i> Tambah Bahan
                                </button>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0 align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="ps-3">Nama Bahan</th>
                                                <th>Stok</th>
                                                <th>Satuan</th>
                                                <th>Min. Stok</th>
                                                <th class="pe-3">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($ingredients as $ing)
                                            <tr class="{{ $ing->stock <= $ing->minimum_stock ? 'table-danger' : '' }}">
                                                <td class="ps-3 fw-semibold">{{ $ing->name }}</td>
                                                <td>
                                                    <span class="{{ $ing->stock <= $ing->minimum_stock ? 'text-danger fw-bold' : '' }}">
                                                        {{ $ing->stock }}
                                                    </span>
                                                </td>
                                                <td><span class="badge bg-secondary bg-opacity-10 text-secondary">{{ $ing->unit }}</span></td>
                                                <td>{{ $ing->minimum_stock }}</td>
                                                <td class="pe-3">
                                                    <form action="{{ url('/manager/ingredients/' . $ing->id . '/minimum-stock') }}" method="POST" class="d-flex gap-1">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="number" step="0.01" name="minimum_stock" value="{{ $ing->minimum_stock }}" class="form-control form-control-sm" style="width: 80px;" required>
                                                        <button type="submit" class="btn btn-outline-dark btn-sm" title="Simpan Batas Minimum">Set</button>
                                                    </form>
                                                </td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-3">Belum ada data bahan baku.</td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Laporan: Daftar Bahan Menipis -->
                        <div class="card shadow-sm border-danger border-opacity-25">
                            <div class="card-header bg-danger bg-opacity-10 text-danger d-flex align-items-center">
                                <i class="bi bi-exclamation-octagon-fill me-2 fs-5"></i>
                                <span class="fw-bold">Laporan Daftar Bahan Menipis</span>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0 align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="ps-3">Nama Bahan</th>
                                                <th>Stok Saat Ini</th>
                                                <th>Batas Minimum</th>
                                                <th class="pe-3">Satuan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($lowStockIngredients ?? [] as $low)
                                            <tr class="table-danger">
                                                <td class="ps-3 fw-semibold">{{ $low->name }}</td>
                                                <td><strong class="text-danger">{{ $low->stock }}</strong></td>
                                                <td>{{ $low->minimum_stock }}</td>
                                                <td class="pe-3"><span class="badge bg-danger text-white">{{ $low->unit }}</span></td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted py-3">
                                                    <i class="bi bi-check-circle text-success me-1"></i> Aman! Tidak ada bahan yang menipis di bawah batas minimum.
                                                </td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar Kanan di Tab Inventaris -->
                    <div class="col-lg-4">
                        <div class="card shadow-sm">
                            <div class="card-header bg-primary text-white d-flex align-items-center">
                                <i class="bi bi-cart-plus-fill me-2"></i>
                                <span>Catat Pembelian Stok Masuk</span>
                            </div>
                            <div class="card-body">
                                <form action="{{ url('/manager/stock-purchases') }}" method="POST">
                                    @csrf
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold text-secondary">Pilih Bahan</label>
                                        <select name="ingredient_id" class="form-select" required>
                                            <option value="">-- Pilih Bahan --</option>
                                            @foreach($ingredients as $ing)
                                                <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold text-secondary">Jumlah Pembelian</label>
                                        <input type="number" step="0.01" name="amount" class="form-control" placeholder="Contoh: 100" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold text-secondary">Tanggal Pembelian</label>
                                        <input type="date" name="purchase_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm">
                                        <i class="bi bi-save me-1"></i> Simpan Pembelian
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="card shadow-sm border-warning border-opacity-50">
                            <div class="card-header bg-warning text-dark d-flex align-items-center">
                                <i class="bi bi-tools me-2"></i>
                                <span class="fw-bold">Form Penyesuaian Stok (Opname)</span>
                            </div>
                            <div class="card-body">
                                <form action="{{ url('/manager/stock-adjustments') }}" method="POST">
                                    @csrf
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold text-secondary">Pilih Bahan</label>
                                        <select name="ingredient_id" class="form-select" required>
                                            <option value="">-- Pilih Bahan --</option>
                                            @foreach($ingredients as $ing)
                                                <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold text-secondary">Jenis Penyesuaian</label>
                                        <select name="type" class="form-select" required>
                                            <option value="Tambah">Tambah Stok (Kelebihan/Koreksi)</option>
                                            <option value="Kurang">Kurangi Stok (Rusak/Basi/Tumpah)</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold text-secondary">Jumlah Penyesuaian</label>
                                        <input type="number" step="0.01" name="amount" class="form-control" placeholder="Contoh: 5" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold text-secondary">Alasan Penyesuaian</label>
                                        <textarea name="reason" class="form-control" rows="2" placeholder="Contoh: Susu basi / Opname fisik" required></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-warning text-dark w-100 py-2 fw-bold shadow-sm">
                                        <i class="bi bi-check2-circle me-1"></i> Simpan Penyesuaian
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. TAB MENU, HPP, & MARGIN -->
            <div class="tab-pane fade" id="menu-pane" role="tabpanel" aria-labelledby="menu-tab">
                <div class="card shadow-sm">
                    <div class="card-header bg-white text-dark d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-journal-text text-success me-2 fs-5"></i>
                            <span>Daftar Menu, HPP, & Margin Keuntungan</span>
                        </div>
                        <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#addMenuModal">
                            <i class="bi bi-plus-lg me-1"></i> Tambah Menu Baru
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Nama Menu</th>
                                        <th>Harga Jual</th>
                                        <th>HPP</th>
                                        <th>Margin (%)</th>
                                        <th>Resep Komponen</th>
                                        <th class="pe-3 text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($menus ?? [] as $menu)
                                    <tr>
                                        <td class="ps-3 fw-semibold">
                                            {{ $menu->name }}
                                            <div class="small text-muted">{{ ucfirst($menu->category ?? 'Minuman') }}</div>
                                        </td>
                                        <td>Rp {{ number_format($menu->price, 0, ',', '.') }}</td>
                                        <td class="text-muted">Rp {{ number_format($menu->calculateHpp(), 0, ',', '.') }}</td>
                                        <td>
                                            <span class="badge bg-success bg-opacity-10 text-success fw-bold">
                                                {{ number_format($menu->calculateMarginPercentage(), 1) }}%
                                            </span>
                                        </td>
                                        <td>
                                            @if($menu->recipes->count() > 0)
                                                <span class="badge bg-info text-dark">{{ $menu->recipes->count() }} Bahan</span>
                                            @else
                                                <span class="badge bg-warning text-dark">Belum ada resep</span>
                                            @endif
                                        </td>
                                        <td class="pe-3 text-end">
                                            <button type="button" class="btn btn-outline-primary btn-sm me-1" data-bs-toggle="modal" data-bs-target="#recipeModal{{ $menu->id }}" title="Kelola Resep">
                                                <i class="bi bi-list-check"></i> Resep
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm me-1" data-bs-toggle="modal" data-bs-target="#editPriceModal{{ $menu->id }}" title="Ubah Harga Jual">
                                                <i class="bi bi-tag"></i> Harga
                                            </button>
                                            <form action="{{ url('/manager/menus/' . $menu->id . '/toggle-status') }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm {{ $menu->is_active ? 'btn-success' : 'btn-secondary' }}" title="Aktifkan/Nonaktifkan">
                                                    {{ $menu->is_active ? 'Aktif' : 'Nonaktif' }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-3">Belum ada data menu.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. TAB LAPORAN PENJUALAN -->
            <div class="tab-pane fade" id="reports-pane" role="tabpanel" aria-labelledby="reports-tab">
                <div class="card shadow-sm">
                    <div class="card-header bg-white text-dark d-flex align-items-center">
                        <i class="bi bi-bar-chart-fill text-success me-2 fs-5"></i>
                        <span>Laporan Penjualan per Menu</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Nama Menu</th>
                                        <th>Total Porsi Terjual</th>
                                        <th class="pe-3">Total Pendapatan Kotor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($salesReport ?? [] as $sale)
                                    <tr>
                                        <td class="ps-3 fw-semibold">{{ $sale->menu->name ?? 'Menu Dihapus' }}</td>
                                        <td>{{ $sale->total_qty }} porsi</td>
                                        <td class="pe-3 fw-bold text-success">Rp {{ number_format($sale->total_revenue, 0, ',', '.') }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-3">Belum ada transaksi penjualan yang tercatat.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. TAB RIWAYAT & LOG STOK -->
            <div class="tab-pane fade" id="history-pane" role="tabpanel" aria-labelledby="history-tab">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white text-dark d-flex align-items-center">
                                <i class="bi bi-clock-history text-primary me-2 fs-5"></i>
                                <span>Riwayat Log Pembelian Stok Masuk</span>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0 align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="ps-3">Tanggal</th>
                                                <th>Bahan</th>
                                                <th>Jumlah</th>
                                                <th class="pe-3">Oleh</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($stockPurchases ?? [] as $purchase)
                                            <tr>
                                                <td class="ps-3">{{ \Carbon\Carbon::parse($purchase->purchase_date)->format('d/m/Y') }}</td>
                                                <td class="fw-semibold">{{ $purchase->ingredient->name ?? '-' }}</td>
                                                <td>{{ $purchase->amount }} {{ $purchase->ingredient->unit ?? '' }}</td>
                                                <td class="pe-3"><span class="badge bg-light text-dark border">{{ $purchase->user->name ?? '-' }}</span></td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted py-3">Belum ada riwayat pembelian.</td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white text-dark d-flex align-items-center">
                                <i class="bi bi-sliders text-secondary me-2 fs-5"></i>
                                <span>Riwayat Penyesuaian Stok / Opname</span>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0 align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="ps-3">Waktu</th>
                                                <th>Bahan</th>
                                                <th>Jenis</th>
                                                <th>Jumlah</th>
                                                <th class="pe-3">Alasan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($stockAdjustments ?? [] as $adj)
                                            <tr>
                                                <td class="ps-3 text-muted small">{{ $adj->created_at->format('d/m/Y H:i') }}</td>
                                                <td class="fw-semibold">{{ $adj->ingredient->name ?? '-' }}</td>
                                                <td>
                                                    <span class="badge {{ $adj->type === 'Tambah' ? 'bg-success' : 'bg-danger' }}">
                                                        {{ $adj->type }}
                                                    </span>
                                                </td>
                                                <td>{{ $adj->amount }} {{ $adj->ingredient->unit ?? '' }}</td>
                                                <td class="pe-3 small text-muted">{{ $adj->reason }}</td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-3">Belum ada riwayat penyesuaian.</td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- MODAL: TAMBAH BAHAN BARU -->
    <div class="modal fade" id="addIngredientModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ url('/manager/ingredients') }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold"><i class="bi bi-box-seam me-1"></i> Tambah Bahan Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Nama Bahan</label>
                            <input type="text" name="name" class="form-control" placeholder="Contoh: Biji Kopi Robusta" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Satuan Dasar</label>
                            <select name="unit" class="form-select" required>
                                <option value="g">Gram (g)</option>
                                <option value="ml">Mililiter (ml)</option>
                                <option value="pcs">Pcs (pcs)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Stok Awal</label>
                            <input type="number" step="0.01" name="stock" class="form-control" value="0" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Harga per Satuan Dasar (Rp)</label>
                            <input type="number" step="0.01" name="price_per_unit" class="form-control" placeholder="Contoh: 150" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-dark btn-sm">Simpan Bahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL: TAMBAH MENU BARU -->
    <div class="modal fade" id="addMenuModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ url('/manager/menus') }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold"><i class="bi bi-journal-plus me-1"></i> Tambah Menu Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Nama Menu</label>
                            <input type="text" name="name" class="form-control" placeholder="Contoh: Nasi Goreng Spesial" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Kategori</label>
                            <select name="category" class="form-select" required>
                                <option value="Makanan">Makanan</option>
                                <option value="Minuman">Minuman</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Harga Jual (Rp)</label>
                            <input type="number" name="price" class="form-control" placeholder="Contoh: 25000" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success btn-sm">Simpan Menu</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL GANTI PASSWORD STAF -->
    <div class="modal fade" id="changePasswordModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('password.update') }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold"><i class="bi bi-key me-1"></i> Ganti Password Akun</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Password Saat Ini</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Password Baru (Min. 8 Karakter)</label>
                            <input type="password" name="password" class="form-control" minlength="8" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Konfirmasi Password Baru</label>
                            <input type="password" name="password_confirmation" class="form-control" minlength="8" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-dark btn-sm">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL PER MENU (UBAH HARGA & KELOLA RESEP) -->
    @if(isset($menus))
        @foreach($menus as $menu)
        <!-- Modal Ubah Harga Jual -->
        <div class="modal fade" id="editPriceModal{{ $menu->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-sm">
                <div class="modal-content">
                    <form action="{{ url('/manager/menus/' . $menu->id . '/price') }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <div class="modal-header">
                            <h6 class="modal-title fw-bold">Ubah Harga: {{ $menu->name }}</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Harga Jual Baru (Rp)</label>
                                <input type="number" name="price" class="form-control" value="{{ $menu->price }}" required>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="submit" class="btn btn-secondary btn-sm w-100">Perbarui Harga</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Kelola Resep Multi-Bahan -->
        <div class="modal fade" id="recipeModal{{ $menu->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-light">
                        <h5 class="modal-title fw-bold"><i class="bi bi-list-check me-1"></i> Kelola Resep: {{ $menu->name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <h6 class="fw-bold mb-3">Daftar Bahan Resep Saat Ini:</h6>
                        <div class="table-responsive mb-4">
                            <table class="table table-sm table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>Nama Bahan</th>
                                        <th>Takaran per Porsi</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($menu->recipes as $recipe)
                                    <tr>
                                        <td>{{ $recipe->ingredient->name ?? '-' }}</td>
                                        <td>{{ $recipe->amount }} {{ $recipe->ingredient->unit ?? '' }}</td>
                                        <td class="text-center">
                                            <form action="{{ url('/manager/recipes/' . $recipe->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm py-0 px-2" title="Hapus Bahan Resep">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted">Belum ada resep. Menu tanpa resep tidak dapat dipesan.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Form Tambah Bahan ke Resep -->
                        <form action="{{ url('/manager/menus/' . $menu->id . '/recipes') }}" method="POST" class="bg-light p-3 rounded border">
                            @csrf
                            <h6 class="fw-bold mb-3 text-primary"><i class="bi bi-plus-circle me-1"></i> Tambah / Perbarui Bahan Resep</h6>
                            <div class="row g-2 align-items-end">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Pilih Bahan</label>
                                    <select name="ingredient_id" class="form-select form-select-sm" required>
                                        <option value="">-- Pilih Bahan Baku --</option>
                                        @foreach($ingredients as $ing)
                                            <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">Takaran / Qty per Porsi</label>
                                    <input type="number" step="0.001" name="quantity" class="form-control form-control-sm" placeholder="Contoh: 18" required>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary btn-sm w-100">Tambah</button>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    @endif

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>