<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Kasir - Kedai Kopi Senja</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">Kasir | Kedai Kopi Senja</a>
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm">Logout</button>
            </form>
        </div>
    </nav>

    <div class="container my-4">
        <h2>Daftar Pesanan Masuk</h2>
        <p class="text-muted">Kelola status pesanan pelanggan dan reset sandi akun di sini.</p>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="card shadow-sm">
            <div class="card-body">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Kode Pesanan</th>
                            <th>No Meja</th>
                            <th>Total (Rp)</th>
                            <th>Status</th>
                            <th>Aksi Kasir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Contoh looping data pesanan dari Controller -->
                        {{-- @foreach($orders as $order) --}}
                        <tr>
                            <td>KS-20261113-1001</td>
                            <td>3</td>
                            <td>Rp 45.000</td>
                            <td><span class="badge bg-warning text-dark">Baru</span></td>
                            <td>
                                <!-- Tombol Ubah Status (Berjenjang) -->
                                <form action="#" method="POST" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="status" value="Diproses">
                                    <button type="submit" class="btn btn-sm btn-primary">Proses</button>
                                </form>
                                <!-- Tombol Batalkan Pesanan (Hanya jika status Baru) -->
                                <form action="#" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Batalkan pesanan ini?')">Batalkan</button>
                                </form>
                            </td>
                        </tr>
                        {{-- @endforeach --}}
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>