<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Pesanan Baru - Kasir Kedai Kopi Senja</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="/cashier">Kasir | Kedai Kopi Senja</a>
            <a href="/cashier" class="btn btn-outline-light btn-sm">Kembali ke Dasbor</a>
        </div>
    </nav>

    <div class="container my-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Formulir Pesanan Langsung (Offline)</h5>
                    </div>
                    <div class="card-body">
                        @if(session('error'))
                            <div class="alert alert-danger">{{ session('error') }}</div>
                        @endif

                        <form action="{{ route('cashier.orders.store') }}" method="POST">
                            @csrf
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Nomor Meja (1 - 10)</label>
                                <input type="number" name="table_number" class="form-control" min="1" max="10" value="{{ old('table_number', 1) }}" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Metode Pembayaran</label>
                                <select name="payment_method" class="form-select" required>
                                    <option value="Tunai">Tunai</option>
                                    <option value="QRIS">QRIS</option>
                                </select>
                            </div>

                            <hr>
                            <label class="form-label fw-bold mb-2">Pilih Menu & Jumlah Porsi</label>
                            
                            <div id="items-container">
                                <div class="row item-row mb-2 align-items-end">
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
                                        <button type="button" class="btn btn-danger btn-sm w-100" onclick="removeItem(this)">×</button>
                                    </div>
                                </div>
                            </div>

                            <button type="button" class="btn btn-outline-secondary btn-sm mt-2 mb-4" onclick="addItemRow()">+ Tambah Menu Lain</button>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">Proses Pesanan & Potong Stok</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let rowIndex = 1;
        function addItemRow() {
            let container = document.getElementById('items-container');
            let row = document.createElement('div');
            row.className = 'row item-row mb-2 align-items-end';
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
                    <button type="button" class="btn btn-danger btn-sm w-100" onclick="removeItem(this)">×</button>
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