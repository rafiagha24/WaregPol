<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $error = 'Username/email dan password wajib diisi.';
    } else {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT id, name, username, email, password, role FROM users WHERE username = :u OR email = :e LIMIT 1');
        $stmt->execute([
            ':u' => $identifier,
            ':e' => $identifier,
        ]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'       => (int) $user['id'],
                'name'     => $user['name'],
                'username' => $user['username'],
                'email'    => $user['email'],
                'role'     => $user['role'],
            ];
            set_flash('success', 'Selamat datang kembali, ' . $user['name'] . '!');
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Username/email atau password salah.';
        }
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — WaregPol Food Ordering</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body d-flex align-items-center justify-content-center min-vh-100 p-3">

<div class="auth-card card border-0 shadow-lg rounded-4 overflow-hidden" style="max-width: 440px; width: 100%;">
    <div class="auth-header text-white text-center p-4">
        <div class="brand-icon-lg mx-auto mb-2 d-inline-flex align-items-center justify-content-center">
            <i class="bi bi-shop-window fs-3"></i>
        </div>
        <h1 class="h4 fw-bold mb-1">WaregPol Food Ordering</h1>
        <p class="small mb-0 opacity-75">Sistem Pemesanan Makanan Digital</p>
    </div>

    <div class="card-body p-4">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> small py-2 rounded-3">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger small py-2 rounded-3">
                <i class="bi bi-exclamation-circle me-1"></i> <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="mb-3">
                <label for="identifier" class="form-label fw-semibold small">Username atau Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                    <input type="text" class="form-control" id="identifier" name="identifier" value="<?= e($identifier) ?>" placeholder="contoh: admin" required autofocus>
                    <div class="invalid-feedback">Masukkan username atau email Anda.</div>
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label fw-semibold small">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required minlength="6">
                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="#password" aria-label="Tampilkan password">
                        <i class="bi bi-eye"></i>
                    </button>
                    <div class="invalid-feedback">Password minimal 6 karakter.</div>
                </div>
            </div>

            <button type="submit" class="btn btn-brand w-100 py-2 fw-semibold rounded-3 mt-2">
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
            </button>
        </form>

        <div class="text-center mt-3 small">
            Belum punya akun? <a href="register.php" class="text-brand fw-semibold text-decoration-none">Daftar Pelanggan</a>
        </div>

        <hr class="my-3">
        <div class="bg-light rounded-3 p-3 small">
            <div class="fw-semibold text-dark mb-1"><i class="bi bi-info-circle text-brand me-1"></i> Akun Demo:</div>
            <div class="d-flex justify-content-between text-muted">
                <span>Admin: <code>admin</code> / <code>password</code></span>
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fill-demo" data-user="admin" data-pass="password">Isi</button>
            </div>
            <div class="d-flex justify-content-between text-muted mt-1">
                <span>Pelanggan: <code>pelanggan</code> / <code>password</code></span>
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fill-demo" data-user="pelanggan" data-pass="password">Isi</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
