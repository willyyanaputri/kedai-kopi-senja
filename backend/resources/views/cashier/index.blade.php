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
        <h2>Panel Kontrol Kasir</h2>
        <p class="text-muted">Kelola status pesanan pelanggan dan reset sandi akun di sini.</p>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <!-- Nav tabs -->
        <ul class="nav nav-tabs mb-4" id="cashierTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="orders-tab" data-bs-toggle="tab" data-bs-target="#orders" type="button" role="tab">Daftar Pesanan Masuk</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="customers-tab" data-bs-toggle="tab" data-bs-target="#customers" type="button" role="tab">Reset Password Pelanggan</button>
            </li>
        </ul>

        <div class="tab-content" id="cashierTabContent">
            <!-- Tab Daftar Pesanan -->
            <!-- Letakkan tombol ini tepat di atas tabel daftar pesanan pada cashier/index.blade.php -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Daftar Pesanan Masuk</h5>
                <a href="{{ route('cashier.orders.create') }}" class="btn btn-primary btn-sm">+ Buat Pesanan Baru (Offline)</a>
            </div>
            <div class="tab-pane fade show active" id="orders" role="tabpanel">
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
                                @forelse($orders as $order)
                                <tr>
                                    <td>{{ $order->order_code }}</td>
                                    <td>{{ $order->table_number }}</td>
                                    <td>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                                    <td>
                                        <span class="badge @if($order->status === 'Baru') bg-warning text-dark @elseif($order->status === 'Diproses') bg-primary @else bg-success @endif">
                                            {{ $order->status }}
                                        </span>
                                    </td>
                                    <td>
                                        <!-- Tombol Lihat Rincian Struk -->
                                        <button type="button" class="btn btn-sm btn-info text-white me-1" onclick="viewOrderReceipt({{ $order->id }})">
                                            📄 Struk
                                        </button>

                                        @if($order->status === 'Baru')
                                            <form action="{{ url('/cashier/orders/' . $order->id . '/status') }}" method="POST" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="status" value="Diproses">
                                                <button type="submit" class="btn btn-sm btn-primary">Proses</button>
                                            </form>
                                            <form action="{{ url('/cashier/orders/' . $order->id . '/cancel') }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Batalkan pesanan ini?')">Batalkan</button>
                                            </form>
                                        @elseif($order->status === 'Diproses')
                                            <form action="{{ url('/cashier/orders/' . $order->id . '/status') }}" method="POST" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="status" value="Selesai">
                                                <button type="submit" class="btn btn-sm btn-success">Selesai</button>
                                            </form>
                                        @else
                                            <span class="text-muted small">Selesai</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Belum ada pesanan masuk.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tab Reset Password Pelanggan -->
            <div class="tab-pane fade" id="customers" role="tabpanel">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title mb-3">Daftar Akun Pelanggan</h5>
                        <table class="table table-bordered table-striped align-middle">
                            <thead class="table-secondary">
                                <tr>
                                    <th>Nama</th>
                                    <th>Nomor HP</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($customers ?? [] as $customer)
                                <tr>
                                    <td>{{ $customer->name }}</td>
                                    <td>{{ $customer->phone }}</td>
                                    <td>
                                        <form action="{{ url('/cashier/customers/' . $customer->id . '/reset-password') }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-warning" onclick="return confirm('Reset password untuk pelanggan ini?')">Reset Password</button>
                                        </form>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted">Tidak ada data pelanggan.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Bootstrap untuk Menampilkan Struk Rincian Pesanan -->
    <div class="modal fade" id="receiptModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header bg-dark text-white">
            <h5 class="modal-title">Struk Rincian Pesanan</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body" id="receiptContent">
            <p class="text-center text-muted">Memuat data...</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">🖨️ Cetak Struk</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    function viewOrderReceipt(orderId) {
        var myModal = new bootstrap.Modal(document.getElementById('receiptModal'));
        myModal.show();

        document.getElementById('receiptContent').innerHTML = '<p class="text-center text-muted">Memuat data struk...</p>';

        fetch('/cashier/orders/' + orderId)
            .then(response => response.json())
            .then(res => {
                if (res.success) {
                    let order = res.data;
                    let itemsHtml = '';
                    
                    order.items.forEach(item => {
                        itemsHtml += `
                            <tr>
                                <td>${item.menu ? item.menu.name : 'Menu Dihapus'} (${item.quantity}x)</td>
                                <td class="text-end">Rp ${Number(item.subtotal_item).toLocaleString('id-ID')}</td>
                            </tr>
                        `;
                    });

                    let html = `
                        <div class="text-center mb-3">
                            <h4 class="fw-bold mb-0">Kedai Kopi Senja</h4>
                            <p class="text-muted small">Kode Pesanan: ${order.order_code}</p>
                        </div>
                        <hr>
                        <div class="small mb-2">
                            <div><strong>No. Meja:</strong> ${order.table_number}</div>
                            <div><strong>Metode Bayar:</strong> ${order.payment_method}</div>
                            <div><strong>Status:</strong> <span class="badge bg-secondary">${order.status}</span></div>
                            <div><strong>Waktu:</strong> ${order.created_at}</div>
                        </div>
                        <table class="table table-sm mt-3">
                            <thead>
                                <tr>
                                    <th>Item (Porsi)</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${itemsHtml}
                            </tbody>
                        </table>
                        <hr>
                        <div class="small">
                            <div class="d-flex justify-content-between">
                                <span>Subtotal</span>
                                <span>Rp ${Number(order.subtotal).toLocaleString('id-ID')}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Biaya Layanan (5%)</span>
                                <span>Rp ${Number(order.service_charge).toLocaleString('id-ID')}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Pajak (10%)</span>
                                <span>Rp ${Number(order.tax).toLocaleString('id-ID')}</span>
                            </div>
                            <div class="d-flex justify-content-between fw-bold mt-2 fs-6 border-top pt-2">
                                <span>Total Akhir</span>
                                <span>Rp ${Number(order.total_amount).toLocaleString('id-ID')}</span>
                            </div>
                        </div>
                    `;
                    document.getElementById('receiptContent').innerHTML = html;
                } else {
                    document.getElementById('receiptContent').innerHTML = '<p class="text-danger text-center">Gagal memuat rincian pesanan.</p>';
                }
            })
            .catch(err => {
                document.getElementById('receiptContent').innerHTML = '<p class="text-danger text-center">Terjadi kesalahan koneksi.</p>';
            });
    }
    </script>
</body>
</html>