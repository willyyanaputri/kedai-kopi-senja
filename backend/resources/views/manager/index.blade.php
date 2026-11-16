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
        <p class="text-muted">Kelola inventaris bahan baku, pembelian stok, dan sinkronisasi supplier eksternal.</p>

        <!-- Tombol Sinkronisasi Supplier API -->
        <div class="mb-4">
            <a href="/manager/supplier/sync" class="btn btn-success">🔄 Tarik Harga Terbaru dari Supplier API</a>
        </div>

        <div class="row">
            <!-- Tabel Bahan Baku & Minimum Stok -->
            <div class="col-md-8">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-dark text-white">Inventaris Bahan & Batas Minimum</div>
                    <div class="card-body">
                        <table class="table table-sm table-striped">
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
                                <tr>
                                    <td>Susu UHT</td>
                                    <td>300</td>
                                    <td>ml</td>
                                    <td>50</td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-secondary">Atur Min. Stok</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Form Pencatatan Pembelian Stok Masuk -->
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">Catat Pembelian Stok Masuk</div>
                    <div class="card-body">
                        <form action="{{ url('/manager/stock-purchases') }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Pilih Bahan</label>
                                <select name="ingredient_id" class="form-select" required>
                                    <option value="1">Susu UHT</option>
                                    <option value="2">Biji Kopi Arabika</option>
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
            </div>
        </div>
    </div>
</body>
</html>