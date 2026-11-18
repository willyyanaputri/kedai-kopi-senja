<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Pesanan Baru - Kasir Kedai Kopi Senja</title>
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
        }
    </style>
</head>
<body>
    <!-- Navbar Modern -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-coffee shadow-sm py-3">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold" href="/cashier">
                <i class="bi bi-cup-hot-fill text-warning me-2"></i>Kasir | Kedai Kopi Senja
            </a>
            <a href="/cashier" class="btn btn-outline-light btn-sm px-3 rounded-pill">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Dasbor
            </a>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white py-3 rounded-top-4">
                        <h5 class="mb-0 fw-bold"><i class="bi bi-cart-plus me-2"></i> Formulir Pesanan Langsung (Offline)</h5>
                    </div>
                    <div class="card-body p-4">
                        @if(session('error'))
                            <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        @endif

                        <form action="{{ route('cashier.orders.store') }}" method="POST">
                            @csrf
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold small text-secondary">Nomor Meja (1 - 10)</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bi bi-table text-muted"></i></span>
                                        <input type="number" name="table_number" class="form-control" min="1" max="10" value="{{ old('table_number', 1) }}" required>
                                    </div>
                                </div>

                                <div class="col-md-6 mb-4">
                                    <label class="form-label fw-bold small text-secondary">Metode Pembayaran</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bi bi-wallet2 text-muted"></i></span>
                                        <select name="payment_method" class="form-select" required>
                                            <option value="Tunai">Tunai</option>
                                            <option value="QRIS">QRIS</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <hr class="text-muted my-2">
                            <label class="form-label fw-bold mb-3 text-secondary"><i class="bi bi-cup-hot me-1"></i> Pilih Menu & Jumlah Porsi</label>
                            
                            <div id="items-container" class="bg-light p-3 rounded-3 mb-3">
                                <div class="row item-row mb-3 align-items-end">
                                    <div class="col-md-7">
                                        <label class="form-label small text-muted">Menu</label>
                                        <select name="items[0][menu_id]" class="form-select" required>
                                            <option value="">-- Pilih Menu --</option>
                                            @foreach($menus as $menu)
                                                <option value="{{ $menu->id }}">{{ $menu->name }} (Rp {{ number_format($menu->price, 0, ',', '.') }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small text-muted">Jumlah (Porsi)</label>
                                        <input type="number" name="items[0][quantity]" class="form-control" min="1" value="1" required>
                                    </div>
                                    <div class="col-md-1">
                                        <button type="button" class="btn btn-danger btn-sm w-100 shadow-sm" onclick="removeItem(this)" title="Hapus Baris">×</button>
                                    </div>
                                </div>
                            </div>

                            <button type="button" class="btn btn-outline-secondary btn-sm mt-1 mb-4 shadow-sm px-3" onclick="addItemRow()">
                                <i class="bi bi-plus me-1"></i> Tambah Menu Lain
                            </button>

                            <div class="d-grid mt-2">
                                <button type="submit" class="btn btn-primary btn-lg fw-semibold shadow-sm py-2.5">
                                    <i class="bi bi-check-circle me-1"></i> Proses Pesanan & Potong Stok
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let rowIndex = 1;
        function addItemRow() {
            let container = document.getElementById('items-container');
            let row = document.createElement('div');
            row.className = 'row item-row mb-3 align-items-end';
            row.innerHTML = `
                <div class="col-md-7">
                    <select name="items[${rowIndex}][menu_id]" class="form-select" required>
                        <option value="">-- Pilih Menu --</option>
                        @foreach($menus as $menu)
                            <option value="{{ $menu->id }}">{{ $menu->name }} (Rp {{ number_format($menu->price, 0, ',', '.') }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <input type="number" name="items[${rowIndex}][quantity]" class="form-control" min="1" value="1" required>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-danger btn-sm w-100 shadow-sm" onclick="removeItem(this)">×</button>
                </div>
            `;
            container.appendChild(row);
            rowIndex++;
        }

        function removeItem(btn) {
            let rows = document.getElementsByClassName('item-row');
            if (rows.length > 1) {
                btn.closest('.item-row').remove();
            } else {
                alert('Minimal harus ada 1 item pesanan.');
            }
        }
    </script>
</body>
</html>