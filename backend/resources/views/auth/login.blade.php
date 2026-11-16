<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Staf - Kedai Kopi Senja</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center py-4" style="height: 100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <h3 class="fw-bold">☕ Kedai Kopi Senja</h3>
                            <p class="text-muted small">Portal Masuk Khusus Manajer & Kasir</p>
                        </div>

                        @if($errors->any())
                            <div class="alert alert-danger py-2">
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
                                <label for="phone" class="form-label">Nomor HP</label>
                                <input type="text" class="form-control" id="phone" name="phone" value="{{ old('phone') }}" required autofocus placeholder="Contoh: 081234567890">
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required placeholder="••••••••">
                            </div>
                            <button type="submit" class="btn btn-dark w-100 py-2 mb-3">Masuk ke Dasbor</button>
                        </form>

                        <div class="text-center mt-3 small text-muted">
                            <p class="mb-1">Akun Uji Manajer: <code>081234567890</code> (Pass: <code>password123</code>)</p>
                            <p class="mb-0">Akun Uji Kasir: <code>081234567891</code> (Pass: <code>password123</code>)</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>