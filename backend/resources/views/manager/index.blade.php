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
            color: #6c757d;
            font-weight: 600;
            border: none;
            border-bottom: 3px solid transparent;
            padding: 0.75rem 1.25rem;
            transition: all 0.2s ease-in-out;
        }
        .nav-tabs .nav-link:hover {
            color: #3b2314;
        }
        .nav-tabs .nav-link.active {
            color: #3b2314;
            background: transparent;
            border-bottom-color: #3b2314;
        }
        .table tr {
            vertical-align: middle;
        }
    </style>
</head>
<body>
    <!-- Navbar Manajer -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-coffee shadow-sm py-3">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold" href="#">
                <i class="bi bi-cup-hot-fill text-warning me-2"></i>Kedai Kopi Senja <span class="badge bg-warning text-dark ms-2 fs-6">Manajer</span>
            </a>
            <div class="d-flex align-items-center gap-2">
                <!-- Tombol Sinkronisasi Supplier -->
                <form action="{{ route('manager.supplier.sync') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-outline-warning btn-sm px-3 rounded-pill shadow-sm">
                        <i class="bi bi-cloud-arrow-down-fill me-1"></i> Tarik Harga Supplier API
                    </button>
                </form>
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
                <p class="text-muted mb-0">Kelola inventaris bahan, resep, menu, pembelian, penyesuaian stok, dan laporan.</p>
            </div>
        </div>

        <!-- Notifikasi Flash Message (Sukses / Fallback Error) -->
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

        <!-- Nav tabs Manajer -->
        <ul class="nav nav-tabs mb-4 border-bottom" id="managerTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="ingredients-tab" data-bs-toggle="tab" data-bs-target="#ingredients" type="button" role="tab">
                    <i class="bi bi-box-seam me-1"></i> Bahan & Stok
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="menus-tab" data-bs-toggle="tab" data-bs-target="#menus" type="button" role="tab">
                    <i class="bi bi-journal-text me-1"></i> Menu & Resep (HPP)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="purchases-tab" data-bs-toggle="tab" data-bs-target="#purchases" type="button" role="tab">
                    <i class="bi bi-cart-plus me-1"></i> Pembelian & Opname
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="reports-tab" data-bs-toggle="tab" data-bs-target="#reports" type="button" role="tab">
                    <i class="bi bi-file-earmark-bar-graph me-1"></i> Laporan
                </button>
            </li>
        </ul>

        <div class="tab-content" id="managerTabContent">
            <!-- Tab 1: Bahan & Stok -->
            <div class="tab-pane fade show active" id="ingredients" role="tabpanel">
                <div class="card shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="card-title mb-0 fw-bold text-secondary"><i class="bi bi-box-seam me-1"></i> Master Data Bahan Baku</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3 py-3">Nama Bahan</th>
                                        <th class="py-3">Satuan</th>
                                        <th class="py-3">Stok Saat Ini</th>
                                        <th class="py-3">Batas Minimum</th>
                                        <th class="pe-3 py-3 text-end">Harga per Satuan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($ingredients as $ing)
                                    <tr>
                                        <td class="ps-3 fw-semibold text-dark">{{ $ing->name }}</td>
                                        <td><span class="badge bg-secondary bg-opacity-10 text-dark">{{ $ing->unit }}</span></td>
                                        <td class="fw-bold {{ $ing->stock <= $ing->minimum_stock ? 'text-danger' : 'text-success' }}">
                                            {{ $ing->stock }}
                                        </td>
                                        <td>
                                            <form action="{{ route('manager.ingredients.minimum', $ing->id) }}" method="POST" class="d-flex align-items-center gap-2">
                                                @csrf
                                                @method('PATCH')
                                                <input type="number" step="any" name="minimum_stock" value="{{ $ing->minimum_stock }}" class="form-control form-control-sm" style="width: 90px;" required>
                                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="Simpan Batas"><i class="bi bi-check"></i></button>
                                            </form>
                                        </td>
                                        <td class="pe-3 text-end fw-semibold">Rp {{ number_format($ing->price_per_unit, 0, ',', '.') }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">Belum ada data bahan baku.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 2: Menu & Resep -->
            <div class="tab-pane fade" id="menus" role="tabpanel">
                <div class="card shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="card-title mb-0 fw-bold text-secondary"><i class="bi bi-journal-text me-1"></i> Pengelolaan Menu, HPP, & Margin Keuntungan</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3 py-3">Nama Menu</th>
                                        <th class="py-3">Kategori</th>
                                        <th class="py-3">Harga Jual</th>
                                        <th class="py-3">HPP (Modal)</th>
                                        <th class="py-3">Margin Keuntungan</th>
                                        <th class="py-3">Status</th>
                                        <th class="pe-3 py-3 text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($menus as $menu)
                                    @php
                                        // Hitung HPP = sum(takaran resep * harga bahan per satuan)
                                        $hpp = 0;
                                        foreach($menu->recipes as $recipe) {
                                            if($recipe->ingredient) {
                                                $hpp += $recipe->amount * $recipe->ingredient->price_per_unit;
                                            }
                                        }
                                        $margin = $menu->price - $hpp;
                                    @endphp
                                    <tr>
                                        <td class="ps-3 fw-semibold text-dark">{{ $menu->name }}</td>
                                        <td><span class="badge bg-info bg-opacity-10 text-info">{{ $menu->category }}</span></td>
                                        <td class="fw-bold text-success">Rp {{ number_format($menu->price, 0, ',', '.') }}</td>
                                        <td>Rp {{ number_format($hpp, 0, ',', '.') }}</td>
                                        <td class="fw-semibold text-primary">Rp {{ number_format($margin, 0, ',', '.') }}</td>
                                        <td>
                                            <span class="badge {{ $menu->is_active ? 'bg-success' : 'bg-danger' }}">
                                                {{ $menu->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </td>
                                        <td class="pe-3 text-end">
                                            <form action="{{ route('manager.menus.toggle', $menu->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm {{ $menu->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}" title="Ubah Status">
                                                    {{ $menu->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">Belum ada data menu.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 3: Pembelian & Opname Stok -->
            <div class="tab-pane fade" id="purchases" role="tabpanel">
                <div class="row">
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white py-3">
                                <h5 class="card-title mb-0 fw-bold text-secondary"><i class="bi bi-cart-plus me-1"></i> Catat Stok Masuk</h5>
                            </div>
                            <div class="card-body">
                                <form action="{{ route('manager.purchases.store') }}" method="POST">
                                    @csrf
                                    <div class="mb-3">
                                        <label class="form-label fw-bold small">Pilih Bahan</label>
                                        <select name="ingredient_id" class="form-select" required>
                                            <option value="">-- Pilih Bahan Baku --</option>
                                            @foreach($ingredients as $ing)
                                                <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-bold small">Jumlah Pembelian</label>
                                        <input type="number" step="any" name="amount" class="form-control" placeholder="Contoh: 1000" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-bold small">Tanggal Pembelian</label>
                                        <input type="date" name="purchase_date" value="{{ date('Y-m-d') }}" class="form-control" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100 shadow-sm"><i class="bi bi-save me-1"></i> Simpan Stok Masuk</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white py-3">
                                <h5 class="card-title mb-0 fw-bold text-secondary"><i class="bi bi-sliders me-1"></i> Penyesuaian Stok (Rusak/Opname)</h5>
                            </div>
                            <div class="card-body">
                                <form action="{{ route('manager.adjustments.store') }}" method="POST">
                                    @csrf
                                    <div class="mb-3">
                                        <label class="form-label fw-bold small">Pilih Bahan</label>
                                        <select name="ingredient_id" class="form-select" required>
                                            <option value="">-- Pilih Bahan Baku --</option>
                                            @foreach($ingredients as $ing)
                                                <option value="{{ $ing->id }}">{{ $ing->name }} (Stok: {{ $ing->stock }} {{ $ing->unit }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold small">Jenis Penyesuaian</label>
                                            <select name="type" class="form-select" required>
                                                <option value="Kurang">Kurang (Rusak/Hilang)</option>
                                                <option value="Tambah">Tambah (Koreksi)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold small">Jumlah</label>
                                            <input type="number" step="any" name="amount" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-bold small">Alasan Penyesuaian (Wajib)</label>
                                        <textarea name="reason" class="form-control" rows="2" placeholder="Tuliskan alasan penyesuaian stok..." required></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-warning w-100 shadow-sm text-dark fw-semibold"><i class="bi bi-check2-circle me-1"></i> Simpan Penyesuaian</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 4: Laporan -->
            <div class="tab-pane fade" id="reports" role="tabpanel">
                <div class="row">
                    <!-- Bahan Menipis -->
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white py-3">
                                <h5 class="card-title mb-0 fw-bold text-danger"><i class="bi bi-exclamation-triangle me-1"></i> Laporan Bahan Menipis</h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0 align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="ps-3 py-2">Bahan</th>
                                                <th class="py-2">Stok</th>
                                                <th class="pe-3 py-2">Batas Min</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($lowStockIngredients as $low)
                                            <tr>
                                                <td class="ps-3 fw-semibold">{{ $low->name }}</td>
                                                <td class="text-danger fw-bold">{{ $low->stock }} {{ $low->unit }}</td>
                                                <td class="pe-3">{{ $low->minimum_stock }} {{ $low->unit }}</td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="3" class="text-center text-muted py-3">Semua stok bahan aman.</td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Penjualan per Menu -->
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white py-3">
                                <h5 class="card-title mb-0 fw-bold text-success"><i class="bi bi-graph-up-arrow me-1"></i> Laporan Penjualan per Menu</h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0 align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="ps-3 py-2">Menu</th>
                                                <th class="py-2">Terjual</th>
                                                <th class="pe-3 py-2 text-end">Total Pendapatan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($salesReport as $rep)
                                            <tr>
                                                <td class="ps-3 fw-semibold">{{ $rep->menu->name ?? 'Menu Dihapus' }}</td>
                                                <td><span class="badge bg-secondary">{{ $rep->total_qty }} porsi</span></td>
                                                <td class="pe-3 text-end fw-bold text-success">Rp {{ number_format($rep->total_revenue, 0, ',', '.') }}</td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="3" class="text-center text-muted py-3">Belum ada data penjualan.</td>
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

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>