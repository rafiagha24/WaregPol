<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$old = ['name' => '', 'username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name     = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    $old = ['name' => $name, 'username' => $username, 'email' => $email];

    if ($name === '' || mb_strlen($name) < 3) {
        $errors[] = 'Nama lengkap minimal 3 karakter.';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{4,30}$/', $username)) {
        $errors[] = 'Username harus 4–30 karakter (huruf, angka, atau garis bawah).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    if (empty($errors)) {
        $pdo = getDB();
        $check = $pdo->prepare('SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1');
        $check->execute([':u' => $username, ':e' => $email]);
        if ($check->fetch()) {
            $errors[] = 'Username atau email sudah terdaftar.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, username, email, password, role) VALUES (:name, :username, :email, :password, :role)'
            );
            $stmt->execute([
                ':name'     => $name,
                ':username' => $username,
                ':email'    => $email,
                ':password' => $hash,
                ':role'     => 'customer',
            ]);

            set_flash('success', 'Registrasi berhasil! Silakan login dengan akun baru Anda.');
            header('Location: login.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun — WaregPol Food Ordering</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body d-flex align-items-center justify-content-center min-vh-100 p-3">

<div class="auth-card card border-0 shadow-lg rounded-4 overflow-hidden" style="max-width: 460px; width: 100%;">
    <div class="auth-header text-white text-center p-4">
        <div class="brand-icon-lg mx-auto mb-2 d-inline-flex align-items-center justify-content-center">
            <i class="bi bi-person-plus fs-3"></i>
        </div>
        <h1 class="h4 fw-bold mb-1">Buat Akun Pelanggan</h1>
        <p class="small mb-0 opacity-75">Daftar untuk memesan makanan &amp; melacak status pesanan</p>
    </div>

    <div class="card-body p-4">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger small py-2 rounded-3">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" class="needs-validation" id="registerForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="mb-3">
                <label for="name" class="form-label fw-semibold small">Nama Lengkap</label>
                <input type="text" class="form-control" id="name" name="name" value="<?= e($old['name']) ?>" required minlength="3" placeholder="Nama lengkap Anda">
                <div class="invalid-feedback">Nama lengkap minimal 3 karakter.</div>
            </div>

            <div class="mb-3">
                <label for="username" class="form-label fw-semibold small">Username</label>
                <input type="text" class="form-control" id="username" name="username" value="<?= e($old['username']) ?>" required pattern="^[a-zA-Z0-9_]{4,30}$" placeholder="contoh: rafi_atha">
                <div class="invalid-feedback">Username 4–30 karakter (huruf, angka, underscore).</div>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label fw-semibold small">Email</label>
                <input type="email" class="form-control" id="email" name="email" value="<?= e($old['email']) ?>" required placeholder="nama@email.com">
                <div class="invalid-feedback">Masukkan alamat email yang valid.</div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label fw-semibold small">Password</label>
                <input type="password" class="form-control" id="password" name="password" required minlength="6" placeholder="Minimal 6 karakter">
                <div class="invalid-feedback">Password minimal 6 karakter.</div>
            </div>

            <div class="mb-3">
                <label for="confirm_password" class="form-label fw-semibold small">Konfirmasi Password</label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6" placeholder="Ulangi password">
                <div class="invalid-feedback">Konfirmasi password harus sama dengan password.</div>
            </div>

            <button type="submit" class="btn btn-brand w-100 py-2 fw-semibold rounded-3">
                <i class="bi bi-check-circle me-1"></i> Daftar Sekarang
            </button>
        </form>

        <div class="text-center mt-3 small">
            Sudah punya akun? <a href="login.php" class="text-brand fw-semibold text-decoration-none">Masuk di sini</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
