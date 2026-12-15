<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = getDB();
$user = current_user();
$admin = is_admin();

// Statistik utama dari database
$totalCategories = (int) $pdo->query("SELECT COUNT(*) FROM categories WHERE status = 'active'")->fetchColumn();
$totalMenus      = (int) $pdo->query('SELECT COUNT(*) FROM menus')->fetchColumn();
$availableMenus  = (int) $pdo->query('SELECT COUNT(*) FROM menus WHERE is_available = 1')->fetchColumn();

if ($admin) {
    $activeOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending','confirmed','preparing','ready')")->fetchColumn();
    $totalRevenue = (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'completed'")->fetchColumn();

    $statusCountsStmt = $pdo->query('SELECT status, COUNT(*) AS total FROM orders GROUP BY status');
    $statusCounts = [];
    foreach ($statusCountsStmt->fetchAll() as $row) {
        $statusCounts[$row['status']] = (int) $row['total'];
    }

    $recentOrdersStmt = $pdo->query(
        'SELECT o.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
         FROM orders o
         ORDER BY o.created_at DESC
         LIMIT 6'
    );
    $recentOrders = $recentOrdersStmt->fetchAll();
} else {
    $stmtActive = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = :uid AND status IN ('pending','confirmed','preparing','ready')");
    $stmtActive->execute([':uid' => $user['id']]);
    $activeOrders = (int) $stmtActive->fetchColumn();

    $stmtSpend = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE user_id = :uid AND status != 'cancelled'");
    $stmtSpend->execute([':uid' => $user['id']]);
    $totalRevenue = (float) $stmtSpend->fetchColumn();

    $statusCountsStmt = $pdo->prepare('SELECT status, COUNT(*) AS total FROM orders WHERE user_id = :uid GROUP BY status');
    $statusCountsStmt->execute([':uid' => $user['id']]);
    $statusCounts = [];
    foreach ($statusCountsStmt->fetchAll() as $row) {
        $statusCounts[$row['status']] = (int) $row['total'];
    }

    $recentOrdersStmt = $pdo->prepare(
        'SELECT o.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
         FROM orders o
         WHERE o.user_id = :uid
         ORDER BY o.created_at DESC
         LIMIT 6'
    );
    $recentOrdersStmt->execute([':uid' => $user['id']]);
    $recentOrders = $recentOrdersStmt->fetchAll();
}

// Menu unggulan tersedia
$featuredMenus = $pdo->query(
    'SELECT m.*, c.name AS category_name
     FROM menus m
     JOIN categories c ON c.id = m.category_id
     WHERE m.is_available = 1
     ORDER BY m.id ASC
     LIMIT 4'
)->fetchAll();

$pageTitle   = 'Dashboard — WaregPol Food Ordering';
$pageHeading = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Welcome Banner -->
<div class="card border-0 shadow-sm rounded-4 mb-4 hero-banner text-white overflow-hidden">
    <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div>
            <span class="badge bg-white bg-opacity-25 rounded-pill mb-2">
                <i class="bi bi-stars me-1"></i> <?= $admin ? 'Panel Administrator' : 'Portal Pelanggan' ?>
            </span>
            <h2 class="h4 fw-bold mb-1">Halo, <?= e($user['name']) ?>!</h2>
            <p class="mb-0 opacity-75 small">
                <?= $admin
                    ? 'Kelola menu, kategori, pesanan masuk, dan perbarui status pesanan secara real-time.'
                    : 'Jelajahi menu favorit Anda, buat pesanan baru, dan pantau progres pesanan dengan mudah.' ?>
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="order_create.php" class="btn btn-light text-brand fw-semibold rounded-pill px-4">
                <i class="bi bi-bag-plus me-1"></i> Buat Pesanan
            </a>
            <?php if ($admin): ?>
                <a href="menus.php" class="btn btn-outline-light rounded-pill px-4">
                    <i class="bi bi-egg-fried me-1"></i> Kelola Menu
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-danger-subtle text-danger">
                    <i class="bi bi-receipt-cutoff"></i>
                </div>
                <div>
                    <div class="text-muted small">Pesanan Aktif</div>
                    <div class="fs-4 fw-bold text-dark"><?= $activeOrders ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-success-subtle text-success">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <div>
                    <div class="text-muted small"><?= $admin ? 'Pendapatan Selesai' : 'Total Belanja' ?></div>
                    <div class="fs-5 fw-bold text-dark"><?= format_rupiah($totalRevenue) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-warning-subtle text-warning">
                    <i class="bi bi-egg-fried"></i>
                </div>
                <div>
                    <div class="text-muted small">Menu Tersedia</div>
                    <div class="fs-4 fw-bold text-dark"><?= $availableMenus ?> <span class="fs-6 text-muted fw-normal">/ <?= $totalMenus ?></span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card stat-card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-primary-subtle text-primary">
                    <i class="bi bi-tags"></i>
                </div>
                <div>
                    <div class="text-muted small">Kategori Aktif</div>
                    <div class="fs-4 fw-bold text-dark"><?= $totalCategories ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Ringkasan Status Pesanan -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h3 class="h6 fw-bold mb-0">Ringkasan Status Pesanan</h3>
            <a href="orders.php" class="small text-brand text-decoration-none fw-semibold">Lihat Semua <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-2">
            <?php
            $allStatuses = ['pending', 'confirmed', 'preparing', 'ready', 'completed', 'cancelled'];
            foreach ($allStatuses as $st):
                $meta = order_status_meta($st);
                $cnt = $statusCounts[$st] ?? 0;
            ?>
                <div class="col-6 col-md-4 col-lg-2">
                    <a href="orders.php?status=<?= e($st) ?>" class="text-decoration-none">
                        <div class="p-2 px-3 rounded-3 bg-light border d-flex align-items-center justify-content-between status-pill-card">
                            <span class="small text-dark fw-medium text-truncate me-1"><?= e($meta['label']) ?></span>
                            <span class="badge bg-<?= e($meta['badge']) ?> rounded-pill"><?= $cnt ?></span>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Pesanan Terbaru -->
    <div class="col-12 col-xl-8">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-3 px-4 d-flex align-items-center justify-content-between">
                <h3 class="h6 fw-bold mb-0">Pesanan Terbaru</h3>
                <a href="orders.php" class="btn btn-sm btn-outline-secondary rounded-pill">Kelola Pesanan</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th class="ps-4">No. Pesanan</th>
                                <th>Pemesan</th>
                                <th>Tipe</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentOrders)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">Belum ada pesanan tercatat.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentOrders as $ord):
                                    $stMeta = order_status_meta($ord['status']);
                                ?>
                                    <tr>
                                        <td class="ps-4 fw-semibold small">
                                            <?= e($ord['order_number']) ?>
                                            <div class="text-muted fw-normal" style="font-size: 0.72rem;"><?= date('d M Y H:i', strtotime($ord['created_at'])) ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-medium small"><?= e($ord['customer_name']) ?></div>
                                            <div class="text-muted" style="font-size: 0.75rem;"><?= (int) $ord['item_count'] ?> item</div>
                                        </td>
                                        <td class="small"><?= e(strtoupper(str_replace('_', ' ', $ord['order_type']))) ?></td>
                                        <td class="fw-semibold small"><?= format_rupiah($ord['total_amount']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= e($stMeta['badge']) ?> rounded-pill">
                                                <i class="bi <?= e($stMeta['icon']) ?> me-1"></i><?= e($stMeta['label']) ?>
                                            </span>
                                        </td>
                                        <td class="text-end pe-4">
                                            <a href="order_detail.php?id=<?= (int) $ord['id'] ?>" class="btn btn-sm btn-light border rounded-pill">
                                                Detail
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Menu Populer -->
    <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-0 pt-3 px-4 d-flex align-items-center justify-content-between">
                <h3 class="h6 fw-bold mb-0">Menu Tersedia</h3>
                <a href="order_create.php" class="small text-brand text-decoration-none fw-semibold">Pesan</a>
            </div>
            <div class="card-body px-4">
                <?php if (empty($featuredMenus)): ?>
                    <p class="text-muted small mb-0">Belum ada menu tersedia.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($featuredMenus as $m): ?>
                            <div class="d-flex align-items-center gap-3">
                                <img src="<?= e($m['image_url'] ?: 'https://placehold.co/120x120/fde2e4/e63946?text=Menu') ?>"
                                     alt="<?= e($m['name']) ?>"
                                     class="rounded-3 object-fit-cover flex-shrink-0"
                                     style="width: 56px; height: 56px;">
                                <div class="flex-grow-1 overflow-hidden">
                                    <div class="fw-semibold small text-truncate"><?= e($m['name']) ?></div>
                                    <div class="text-muted" style="font-size: 0.75rem;"><?= e($m['category_name']) ?></div>
                                </div>
                                <div class="fw-bold text-brand small text-nowrap"><?= format_rupiah($m['price']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
