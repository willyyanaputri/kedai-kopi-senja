<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Kasir - Kedai Kopi Senja</title>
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
    <!-- Navbar Modern -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-coffee shadow-sm py-3">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold" href="#">
                <i class="bi bi-cup-hot-fill text-warning me-2"></i>Kedai Kopi Senja <span class="badge bg-light text-dark ms-2 fs-6">Kasir</span>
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
                <h2 class="fw-bold text-dark mb-1">Panel Kontrol Kasir</h2>
                <p class="text-muted mb-0">Kelola status pesanan pelanggan, lihat menu siap jual, dan reset sandi akun di sini.</p>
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

        <!-- Nav tabs terstruktur rapi -->
        <ul class="nav nav-tabs mb-4 border-bottom" id="cashierTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="orders-tab" data-bs-toggle="tab" data-bs-target="#orders" type="button" role="tab">
                    <i class="bi bi-receipt me-1"></i> Daftar Pesanan Masuk
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="menus-tab" data-bs-toggle="tab" data-bs-target="#menus" type="button" role="tab">
                    <i class="bi bi-journal-text me-1"></i> Daftar Menu Aktif (Tersedia)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="customers-tab" data-bs-toggle="tab" data-bs-target="#customers" type="button" role="tab">
                    <i class="bi bi-people me-1"></i> Reset Password Pelanggan
                </button>
            </li>
        </ul>

        <div class="tab-content" id="cashierTabContent">
            <!-- Tab 1: Daftar Pesanan -->
            <div class="tab-pane fade show active" id="orders" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-secondary"><i class="bi bi-list-check me-1"></i> Semua Transaksi Pesanan</h5>
                    <a href="{{ route('cashier.orders.create') }}" class="btn btn-primary shadow-sm px-3">
                        <i class="bi bi-plus-circle me-1"></i> Buat Pesanan Baru (Offline)
                    </a>
                </div>

                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3 py-3">Kode Pesanan</th>
                                        <th class="py-3">No Meja</th>
                                        <th class="py-3">Total (Rp)</th>
                                        <th class="py-3">Status</th>
                                        <th class="pe-3 py-3 text-end">Aksi Kasir</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($orders as $order)
                                    <tr>
                                        <td class="ps-3 fw-semibold text-primary">{{ $order->order_code }}</td>
                                        <td>
                                            <span class="badge bg-secondary bg-opacity-10 text-dark border">Meja {{ $order->table_number }}</span>
                                        </td>
                                        <td class="fw-bold text-dark">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                                        <td>
                                            <span class="badge @if($order->status === 'Baru') bg-warning text-dark @elseif($order->status === 'Diproses') bg-primary @else bg-success @endif px-2 py-1">
                                                {{ $order->status }}
                                            </span>
                                        </td>
                                        <td class="pe-3 text-end">
                                            <button type="button" class="btn btn-sm btn-info text-white me-1 shadow-sm" onclick="viewOrderReceipt({{ $order->id }})" title="Lihat Struk">
                                                <i class="bi bi-file-text"></i> Struk
                                            </button>

                                            @if($order->status === 'Baru')
                                                <form action="{{ url('/cashier/orders/' . $order->id . '/status') }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="status" value="Diproses">
                                                    <button type="submit" class="btn btn-sm btn-primary shadow-sm">Proses</button>
                                                </form>
                                                <form action="{{ url('/cashier/orders/' . $order->id . '/cancel') }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-danger shadow-sm" onclick="return confirm('Batalkan pesanan ini?')">Batalkan</button>
                                                </form>
                                            @elseif($order->status === 'Diproses')
                                                <form action="{{ url('/cashier/orders/' . $order->id . '/status') }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="status" value="Selesai">
                                                    <button type="submit" class="btn btn-sm btn-success shadow-sm">Selesai</button>
                                                </form>
                                            @else
                                                <span class="text-muted small fst-italic">Selesai</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">Belum ada pesanan masuk.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 2: Daftar Menu Aktif (Otomatis Habis Jika Bahan Kurang) -->
            <div class="tab-pane fade" id="menus" role="tabpanel">
                <div class="card shadow-sm">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0 fw-bold text-secondary"><i class="bi bi-journal-text me-1"></i> Daftar Menu Siap Jual (Bahan Cukup)</h5>
                        <a href="{{ route('cashier.orders.create') }}" class="btn btn-sm btn-primary">
                            <i class="bi bi-plus-circle me-1"></i> Buat Pesanan Baru
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3 py-3">Nama Menu</th>
                                        <th class="py-3">Kategori</th>
                                        <th class="pe-3 py-3 text-end">Harga Jual</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($menus ?? [] as $menuItem)
                                    <tr>
                                        <td class="ps-3 fw-semibold text-dark">{{ $menuItem->name }}</td>
                                        <td>
                                            <span class="badge bg-success bg-opacity-10 text-success">{{ ucfirst($menuItem->category) }}</span>
                                        </td>
                                        <td class="pe-3 text-end fw-bold text-success">Rp {{ number_format($menuItem->price, 0, ',', '.') }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">Tidak ada menu yang tersedia (bahan baku habis atau belum ada resep).</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 3: Reset Password Pelanggan -->
            <div class="tab-pane fade" id="customers" role="tabpanel">
                <div class="card shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="card-title mb-0 fw-bold text-secondary"><i class="bi bi-shield-lock me-1"></i> Daftar Akun Pelanggan</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3 py-3">Nama</th>
                                        <th class="py-3">Nomor HP</th>
                                        <th class="pe-3 py-3 text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($customers ?? [] as $customer)
                                    <tr>
                                        <td class="ps-3 fw-semibold">{{ $customer->name }}</td>
                                        <td>{{ $customer->phone }}</td>
                                        <td class="pe-3 text-end">
                                            <form action="{{ url('/cashier/customers/' . $customer->id . '/reset-password') }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-warning fw-semibold shadow-sm text-dark" onclick="return confirm('Reset password untuk pelanggan ini?')">
                                                    <i class="bi bi-key me-1"></i> Reset Password
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">Tidak ada data pelanggan.</td>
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

    <!-- Modal Bootstrap untuk Menampilkan Struk Rincian Pesanan -->
    <div class="modal fade" id="receiptModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content border-0 shadow-lg rounded-4">
          <div class="modal-header bg-dark text-white rounded-top-4">
            <h5 class="modal-title"><i class="bi bi-receipt me-2"></i>Struk Rincian Pesanan</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body p-4" id="receiptContent">
            <p class="text-center text-muted">Memuat data...</p>
          </div>
          <div class="modal-footer bg-light rounded-bottom-4">
            <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
            <button type="button" class="btn btn-primary btn-sm px-3" onclick="window.print()"><i class="bi bi-printer me-1"></i> Cetak Struk</button>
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

        document.getElementById('receiptContent').innerHTML = '<p class="text-center text-muted py-3">Memuat data struk...</p>';

        fetch('/cashier/orders/' + orderId)
            .then(response => response.json())
            .then(res => {
                if (res.success) {
                    let order = res.data;
                    let itemsHtml = '';
                    
                    order.items.forEach(item => {
                        itemsHtml += `
                            <tr>
                                <td>${item.menu ? item.menu.name : 'Menu Dihapus'} <span class="text-muted">(${item.quantity}x)</span></td>
                                <td class="text-end">Rp ${Number(item.subtotal_item).toLocaleString('id-ID')}</td>
                            </tr>
                        `;
                    });

                    // Format tanggal/waktu agar rapi dibaca (Contoh: 19/11/2026 15:18)
                    let formattedDate = '-';
                    if (order.created_at) {
                        let dateObj = new Date(order.created_at);
                        formattedDate = dateObj.toLocaleString('id-ID', {
                            day: '2-digit',
                            month: 'long',
                            year: 'numeric',
                            hour: '2-digit',
                            minute: '2-digit'
                        });
                    }

                    let html = `
                        <div class="text-center mb-3">
                            <h4 class="fw-bold mb-0 text-dark">☕ Kedai Kopi Senja</h4>
                            <p class="text-muted small mb-0">Kode Pesanan: <span class="fw-semibold text-dark">${order.order_code}</span></p>
                        </div>
                        <hr class="text-muted">
                        <div class="small mb-3 bg-light p-3 rounded-3">
                            <div class="d-flex justify-content-between mb-1"><span><strong>No. Meja:</strong></span> <span>${order.table_number}</span></div>
                            <div class="d-flex justify-content-between mb-1"><span><strong>Metode Bayar:</strong></span> <span>${order.payment_method}</span></div>
                            <div class="d-flex justify-content-between mb-1"><span><strong>Status:</strong></span> <span class="badge bg-secondary">${order.status}</span></div>
                            <div class="d-flex justify-content-between"><span><strong>Waktu:</strong></span> <span>${formattedDate}</span></div>
                        </div>
                        <table class="table table-sm align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Item (Porsi)</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${itemsHtml}
                            </tbody>
                        </table>
                        <hr class="text-muted">
                        <div class="small">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Subtotal</span>
                                <span>Rp ${Number(order.subtotal).toLocaleString('id-ID')}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Biaya Layanan (5%)</span>
                                <span>Rp ${Number(order.service_charge).toLocaleString('id-ID')}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Pajak (10%)</span>
                                <span>Rp ${Number(order.tax).toLocaleString('id-ID')}</span>
                            </div>
                            <div class="d-flex justify-content-between fw-bold mt-2 fs-6 border-top pt-2 text-dark">
                                <span>Total Akhir</span>
                                <span class="text-primary">Rp ${Number(order.total_amount).toLocaleString('id-ID')}</span>
                            </div>
                        </div>
                    `;
                    document.getElementById('receiptContent').innerHTML = html;
                } else {
                    document.getElementById('receiptContent').innerHTML = '<p class="text-danger text-center py-3">Gagal memuat rincian pesanan.</p>';
                }
            })
            .catch(err => {
                document.getElementById('receiptContent').innerHTML = '<p class="text-danger text-center py-3">Terjadi kesalahan koneksi.</p>';
            });
    }
    </script>
</body>
</html>