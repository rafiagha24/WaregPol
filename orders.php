<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo   = getDB();
$user  = current_user();
$admin = is_admin();

// Handle POST Actions: Update Status, Cancel, Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action  = $_POST['action'] ?? '';
    $orderId = (int) ($_POST['order_id'] ?? 0);

    if ($orderId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            set_flash('danger', 'Pesanan tidak ditemukan.');
        } elseif ($action === 'update_status' && $admin) {
            $newStatus = $_POST['new_status'] ?? '';
            $note      = trim($_POST['status_note'] ?? '');
            $allowed   = allowed_next_statuses($order['status']);

            if (!in_array($newStatus, $allowed, true)) {
                set_flash('danger', 'Transisi status pesanan tidak valid.');
            } else {
                $pdo->beginTransaction();
                $up = $pdo->prepare('UPDATE orders SET status = :st WHERE id = :id');
                $up->execute([':st' => $newStatus, ':id' => $orderId]);

                $meta = order_status_meta($newStatus);
                $log = $pdo->prepare(
                    'INSERT INTO order_status_logs (order_id, status, note, updated_by)
                     VALUES (:oid, :st, :note, :uid)'
                );
                $log->execute([
                    ':oid'  => $orderId,
                    ':st'   => $newStatus,
                    ':note' => $note !== '' ? $note : 'Status diubah menjadi ' . $meta['label'] . '.',
                    ':uid'  => $user['id'],
                ]);
                $pdo->commit();
                set_flash('success', 'Status pesanan ' . $order['order_number'] . ' berhasil diperbarui menjadi ' . $meta['label'] . '.');
            }
        } elseif ($action === 'cancel_order') {
            $isOwner = ((int) $order['user_id'] === (int) $user['id']);
            $canCancel = ($admin && in_array($order['status'], ['pending', 'confirmed'], true))
                || ($isOwner && $order['status'] === 'pending');

            if (!$canCancel) {
                set_flash('danger', 'Pesanan tidak dapat dibatalkan pada status saat ini.');
            } else {
                $pdo->beginTransaction();
                $up = $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = :id");
                $up->execute([':id' => $orderId]);

                $log = $pdo->prepare(
                    "INSERT INTO order_status_logs (order_id, status, note, updated_by)
                     VALUES (:oid, 'cancelled', :note, :uid)"
                );
                $log->execute([
                    ':oid'  => $orderId,
                    ':note' => 'Pesanan dibatalkan oleh ' . $user['name'] . '.',
                    ':uid'  => $user['id'],
                ]);
                $pdo->commit();
                set_flash('warning', 'Pesanan ' . $order['order_number'] . ' telah dibatalkan.');
            }
        } elseif ($action === 'delete_order' && $admin) {
            $del = $pdo->prepare('DELETE FROM orders WHERE id = :id');
            $del->execute([':id' => $orderId]);
            set_flash('success', 'Data pesanan ' . $order['order_number'] . ' berhasil dihapus.');
        }
    }

    $redirect = $_POST['redirect_to'] ?? 'orders.php';
    header('Location: ' . $redirect);
    exit;
}

// Search & Filter
$search       = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$typeFilter   = $_GET['order_type'] ?? '';

$sql = 'SELECT o.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
        FROM orders o
        WHERE 1=1';
$params = [];

if (!$admin) {
    $sql .= ' AND o.user_id = :uid';
    $params[':uid'] = $user['id'];
}
if ($search !== '') {
    $sql .= ' AND (o.order_number LIKE :q1 OR o.customer_name LIKE :q2 OR o.customer_phone LIKE :q3)';
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
    $params[':q3'] = '%' . $search . '%';
}
if (in_array($statusFilter, ['pending', 'confirmed', 'preparing', 'ready', 'completed', 'cancelled'], true)) {
    $sql .= ' AND o.status = :st';
    $params[':st'] = $statusFilter;
}
if (in_array($typeFilter, ['dine_in', 'takeaway', 'delivery'], true)) {
    $sql .= ' AND o.order_type = :ot';
    $params[':ot'] = $typeFilter;
}
$sql .= ' ORDER BY o.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$pageTitle   = 'Daftar Pesanan — WaregPol Food Ordering';
$pageHeading = $admin ? 'Manajemen Pesanan & Status' : 'Riwayat Pesanan Saya';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <form method="GET" action="orders.php" class="d-flex flex-wrap gap-2 flex-grow-1">
        <div class="input-group" style="max-width: 280px;">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Cari no. pesanan / nama...">
        </div>
        <select name="status" class="form-select" style="width: auto;">
            <option value="">Semua Status</option>
            <?php foreach (['pending', 'confirmed', 'preparing', 'ready', 'completed', 'cancelled'] as $st):
                $meta = order_status_meta($st);
            ?>
                <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($meta['label']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="order_type" class="form-select" style="width: auto;">
            <option value="">Semua Tipe</option>
            <option value="dine_in" <?= $typeFilter === 'dine_in' ? 'selected' : '' ?>>Dine-In</option>
            <option value="takeaway" <?= $typeFilter === 'takeaway' ? 'selected' : '' ?>>Takeaway</option>
            <option value="delivery" <?= $typeFilter === 'delivery' ? 'selected' : '' ?>>Delivery</option>
        </select>
        <button type="submit" class="btn btn-dark">Cari</button>
        <?php if ($search !== '' || $statusFilter !== '' || $typeFilter !== ''): ?>
            <a href="orders.php" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <a href="order_create.php" class="btn btn-brand rounded-pill px-4 flex-shrink-0">
        <i class="bi bi-plus-lg me-1"></i> Buat Pesanan Baru
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-muted">
                    <tr>
                        <th class="ps-4">No. Pesanan</th>
                        <th>Pemesan</th>
                        <th>Tipe &amp; Lokasi</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-receipt fs-2 d-block mb-2 opacity-50"></i>
                                Tidak ada pesanan ditemukan.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $ord):
                            $meta = order_status_meta($ord['status']);
                            $nextStatuses = allowed_next_statuses($ord['status']);
                        ?>
                            <tr>
                                <td class="ps-4">
                                    <a href="order_detail.php?id=<?= (int) $ord['id'] ?>" class="fw-bold text-dark text-decoration-none">
                                        <?= e($ord['order_number']) ?>
                                    </a>
                                    <div class="text-muted" style="font-size: 0.74rem;"><?= date('d M Y H:i', strtotime($ord['created_at'])) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold small"><?= e($ord['customer_name']) ?></div>
                                    <div class="text-muted" style="font-size: 0.75rem;"><?= e($ord['customer_phone']) ?> &bull; <?= (int) $ord['item_count'] ?> item</div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border rounded-pill mb-1"><?= e(strtoupper(str_replace('_', ' ', $ord['order_type']))) ?></span>
                                    <div class="text-muted small text-truncate" style="max-width: 180px;"><?= e($ord['table_or_address']) ?></div>
                                </td>
                                <td class="fw-bold text-brand"><?= format_rupiah($ord['total_amount']) ?></td>
                                <td>
                                    <span class="badge bg-<?= e($meta['badge']) ?> rounded-pill">
                                        <i class="bi <?= e($meta['icon']) ?> me-1"></i><?= e($meta['label']) ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4 text-nowrap">
                                    <a href="order_detail.php?id=<?= (int) $ord['id'] ?>" class="btn btn-sm btn-outline-dark rounded-pill me-1">
                                        <i class="bi bi-eye"></i> Detail
                                    </a>

                                    <?php if ($admin && !empty($nextStatuses)):
                                        // Ambil aksi status progres utama (bukan cancelled)
                                        $primaryNext = $nextStatuses[0];
                                        $nextMeta = order_status_meta($primaryNext);
                                    ?>
                                        <form method="POST" action="orders.php" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="order_id" value="<?= (int) $ord['id'] ?>">
                                            <input type="hidden" name="new_status" value="<?= e($primaryNext) ?>">
                                            <button type="submit" class="btn btn-sm btn-primary rounded-pill me-1" title="Ubah ke <?= e($nextMeta['label']) ?>">
                                                <i class="bi bi-arrow-right-circle"></i> <?= e($nextMeta['label']) ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($admin): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger rounded-pill btn-delete-order"
                                                data-bs-toggle="modal"
                                                data-bs-target="#deleteOrderModal"
                                                data-id="<?= (int) $ord['id'] ?>"
                                                data-number="<?= e($ord['order_number']) ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($admin): ?>
<!-- Modal Hapus Pesanan -->
<div class="modal fade" id="deleteOrderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form method="POST" action="orders.php" class="modal-content border-0 shadow rounded-4">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete_order">
            <input type="hidden" name="order_id" id="deleteOrderId">
            <div class="modal-body text-center p-4">
                <div class="text-danger fs-1 mb-2"><i class="bi bi-exclamation-triangle-fill"></i></div>
                <h6 class="fw-bold">Hapus Pesanan?</h6>
                <p class="small text-muted mb-3">Hapus permanen pesanan <strong id="deleteOrderNumber"></strong>?</p>
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-3">Ya, Hapus</button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
