<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Staf - Kedai Kopi Senja</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #f5f0eb 0%, #e3d5c6 100%);
            height: 100vh;
        }
        .card {
            border-radius: 1rem;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
        .btn-coffee {
            background-color: #3b2314;
            color: #fff;
            transition: all 0.2s ease-in-out;
        }
        .btn-coffee:hover {
            background-color: #27170c;
            color: #fff;
        }
        .form-control:focus {
            border-color: #8c6d53;
            box-shadow: 0 0 0 0.25rem rgba(140, 109, 83, 0.25);
        }
    </style>
</head>
<body class="d-flex align-items-center py-4">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="card shadow border-0">
                    <div class="card-body p-4 p-sm-5">
                        <div class="text-center mb-4">
                            <div class="display-6 mb-2">☕</div>
                            <h3 class="fw-bold text-dark mb-1">Kedai Kopi Senja</h3>
                            <p class="text-muted small">Portal Masuk Khusus Manajer & Kasir</p>
                        </div>

                        @if($errors->any())
                            <div class="alert alert-danger border-0 shadow-sm py-2 mb-3">
                                <ul class="mb-0 small">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('login.post') }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label for="phone" class="form-label fw-semibold small text-secondary">Nomor HP</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-phone text-muted"></i></span>
                                    <input type="text" class="form-control border-start-0 ps-0" id="phone" name="phone" value="{{ old('phone') }}" required autofocus placeholder="Contoh: 081234567890">
                                </div>
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label fw-semibold small text-secondary">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
                                    <input type="password" class="form-control border-start-0 ps-0" id="password" name="password" required placeholder="••••••••">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-coffee w-100 py-2.5 fw-semibold shadow-sm mb-3">Masuk ke Dasbor</button>
                        </form>

                        <div class="bg-light p-3 rounded-3 mt-4 border">
                            <p class="mb-1 text-center small fw-bold text-secondary mb-2">Akun Uji Coba (Demo)</p>
                            <div class="small text-muted font-monospace">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Manajer:</span>
                                    <span><code>081234567890</code></span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Kasir:</span>
                                    <span><code>081234567891</code></span>
                                </div>
                                <div class="text-center mt-2 text-dark pt-1 border-top">
                                    <span class="text-muted" style="font-size: 11px;">Password keduanya: <code>password123</code></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>