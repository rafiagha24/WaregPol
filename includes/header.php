<?php
$pageTitle = $pageTitle ?? 'WaregPol — Sistem Pemesanan Makanan';
$user = current_user();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-app">

<div class="app-wrapper d-flex">
    <!-- Sidebar Desktop -->
    <aside class="sidebar d-none d-lg-flex flex-column p-3">
        <a href="dashboard.php" class="brand-logo d-flex align-items-center gap-2 text-decoration-none mb-4 px-2">
            <span class="brand-icon d-inline-flex align-items-center justify-content-center">
                <i class="bi bi-shop-window"></i>
            </span>
            <div>
                <span class="fw-bold fs-5 text-dark d-block lh-1">WaregPol</span>
                <small class="text-muted" style="font-size: 0.72rem;">Food Ordering System</small>
            </div>
        </a>

        <nav class="nav nav-pills flex-column gap-1 flex-grow-1">
            <a class="nav-link <?= nav_active('dashboard.php') ?>" href="dashboard.php">
                <i class="bi bi-speedometer2 me-2"></i> Dashboard
            </a>
            <a class="nav-link <?= nav_active('order_create.php') ?>" href="order_create.php">
                <i class="bi bi-bag-plus me-2"></i> Pesan Makanan
            </a>
            <a class="nav-link <?= nav_active('orders.php') ?> <?= nav_active('order_detail.php') ?>" href="orders.php">
                <i class="bi bi-receipt-cutoff me-2"></i> Daftar Pesanan
            </a>

            <?php if (is_admin()): ?>
                <div class="sidebar-divider my-2 px-2 text-uppercase text-muted fw-semibold" style="font-size: 0.7rem; letter-spacing: .06em;">
                    Manajemen Restoran
                </div>
                <a class="nav-link <?= nav_active('menus.php') ?>" href="menus.php">
                    <i class="bi bi-egg-fried me-2"></i> Kelola Menu
                </a>
                <a class="nav-link <?= nav_active('categories.php') ?>" href="categories.php">
                    <i class="bi bi-tags me-2"></i> Kelola Kategori
                </a>
            <?php endif; ?>
        </nav>

        <div class="sidebar-user mt-auto pt-3 border-top">
            <div class="d-flex align-items-center gap-2 mb-2 px-2">
                <div class="user-avatar">
                    <?= e(strtoupper(substr($user['name'] ?? 'U', 0, 1))) ?>
                </div>
                <div class="overflow-hidden">
                    <div class="fw-semibold text-truncate small"><?= e($user['name'] ?? '') ?></div>
                    <span class="badge <?= is_admin() ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' ?> rounded-pill" style="font-size: 0.68rem;">
                        <?= is_admin() ? 'Administrator' : 'Pelanggan' ?>
                    </span>
                </div>
            </div>
            <a href="logout.php" class="btn btn-outline-danger btn-sm w-100 rounded-3">
                <i class="bi bi-box-arrow-right me-1"></i> Keluar
            </a>
        </div>
    </aside>

    <!-- Offcanvas Sidebar Mobile -->
    <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title fw-bold d-flex align-items-center gap-2" id="mobileSidebarLabel">
                <span class="brand-icon d-inline-flex align-items-center justify-content-center">
                    <i class="bi bi-shop-window"></i>
                </span>
                WaregPol
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">
            <nav class="nav nav-pills flex-column gap-1 flex-grow-1">
                <a class="nav-link <?= nav_active('dashboard.php') ?>" href="dashboard.php">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
                <a class="nav-link <?= nav_active('order_create.php') ?>" href="order_create.php">
                    <i class="bi bi-bag-plus me-2"></i> Pesan Makanan
                </a>
                <a class="nav-link <?= nav_active('orders.php') ?> <?= nav_active('order_detail.php') ?>" href="orders.php">
                    <i class="bi bi-receipt-cutoff me-2"></i> Daftar Pesanan
                </a>
                <?php if (is_admin()): ?>
                    <hr class="my-2">
                    <a class="nav-link <?= nav_active('menus.php') ?>" href="menus.php">
                        <i class="bi bi-egg-fried me-2"></i> Kelola Menu
                    </a>
                    <a class="nav-link <?= nav_active('categories.php') ?>" href="categories.php">
                        <i class="bi bi-tags me-2"></i> Kelola Kategori
                    </a>
                <?php endif; ?>
            </nav>
            <div class="pt-3 border-top">
                <div class="small fw-semibold mb-2"><?= e($user['name'] ?? '') ?> (<?= is_admin() ? 'Admin' : 'Pelanggan' ?>)</div>
                <a href="logout.php" class="btn btn-outline-danger btn-sm w-100">
                    <i class="bi bi-box-arrow-right me-1"></i> Keluar
                </a>
            </div>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="main-content flex-grow-1 d-flex flex-column min-vh-100">
        <!-- Top Navbar (Mobile & Page Context) -->
        <header class="topbar bg-white border-bottom px-3 px-lg-4 py-3 d-flex align-items-center justify-content-between sticky-top">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-light d-lg-none border" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h1 class="h5 mb-0 fw-bold text-dark"><?= e($pageHeading ?? 'Dashboard') ?></h1>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="order_create.php" class="btn btn-brand btn-sm rounded-pill px-3">
                    <i class="bi bi-plus-lg me-1"></i> <span class="d-none d-sm-inline">Pesanan Baru</span>
                </a>
            </div>
        </header>

        <!-- Page Body -->
        <main class="container-fluid px-3 px-lg-4 py-4 flex-grow-1">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm border-0 rounded-3" role="alert" data-auto-dismiss="5000">
                    <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : ($flash['type'] === 'danger' ? 'bi-exclamation-triangle-fill' : 'bi-info-circle-fill') ?> me-2"></i>
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>
