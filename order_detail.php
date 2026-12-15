<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo   = getDB();
$user  = current_user();
$admin = is_admin();

$orderId = (int) ($_GET['id'] ?? 0);
if ($orderId <= 0) {
    set_flash('danger', 'ID pesanan tidak valid.');
    header('Location: orders.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $orderId]);
$order = $stmt->fetch();

if (!$order || (!$admin && (int) $order['user_id'] !== (int) $user['id'])) {
    set_flash('danger', 'Pesanan tidak ditemukan atau Anda tidak memiliki akses.');
    header('Location: orders.php');
    exit;
}

// Ambil item pesanan
$itemStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :oid ORDER BY id ASC');
$itemStmt->execute([':oid' => $orderId]);
$items = $itemStmt->fetchAll();

// Ambil riwayat perubahan status
$logStmt = $pdo->prepare(
    'SELECT l.*, u.name AS actor_name
     FROM order_status_logs l
     LEFT JOIN users u ON u.id = l.updated_by
     WHERE l.order_id = :oid
     ORDER BY l.changed_at DESC, l.id DESC'
);
$logStmt->execute([':oid' => $orderId]);
$logs = $logStmt->fetchAll();

$statusMeta   = order_status_meta($order['status']);
$nextStatuses = allowed_next_statuses($order['status']);
$flowSteps    = ['pending', 'confirmed', 'preparing', 'ready', 'completed'];
$currentStepIndex = array_search($order['status'], $flowSteps, true);

$pageTitle   = 'Detail Pesanan ' . $order['order_number'] . ' — WaregPol';
$pageHeading = 'Detail Pesanan #' . $order['order_number'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-3">
    <a href="orders.php" class="btn btn-sm btn-outline-secondary rounded-pill">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Pesanan
    </a>
</div>

<!-- Progress Bar Status Pesanan -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <div class="text-muted small">Nomor Pesanan</div>
                <h2 class="h5 fw-bold mb-0"><?= e($order['order_number']) ?></h2>
            </div>
            <span class="badge bg-<?= e($statusMeta['badge']) ?> fs-6 rounded-pill px-3 py-2">
                <i class="bi <?= e($statusMeta['icon']) ?> me-1"></i> <?= e($statusMeta['label']) ?>
            </span>
        </div>

        <?php if ($order['status'] === 'cancelled'): ?>
            <div class="alert alert-danger rounded-3 mb-0">
                <i class="bi bi-x-circle-fill me-2"></i> Pesanan ini telah dibatalkan.
            </div>
        <?php else: ?>
            <div class="row g-2 text-center order-stepper">
                <?php foreach ($flowSteps as $i => $step):
                    $stepMeta = order_status_meta($step);
                    $done = ($currentStepIndex !== false && $i <= $currentStepIndex);
                ?>
                    <div class="col">
                        <div class="step-dot mx-auto mb-2 <?= $done ? 'active' : '' ?>">
                            <i class="bi <?= e($stepMeta['icon']) ?>"></i>
                        </div>
                        <div class="small fw-semibold <?= $done ? 'text-dark' : 'text-muted' ?>" style="font-size: 0.78rem;">
                            <?= e($stepMeta['label']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <!-- Detail Item & Info Pemesan -->
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h5 class="h6 fw-bold mb-0">Rincian Item Pesanan</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th class="ps-4">Menu</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Harga Satuan</th>
                                <th class="text-end pe-4">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it):
                                $sub = (float) $it['unit_price_snapshot'] * (int) $it['quantity'];
                            ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-semibold small"><?= e($it['menu_name_snapshot']) ?></div>
                                        <?php if (!empty($it['item_notes'])): ?>
                                            <div class="text-muted" style="font-size: 0.75rem;">
                                                <i class="bi bi-chat-left-text me-1"></i><?= e($it['item_notes']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center fw-semibold"><?= (int) $it['quantity'] ?></td>
                                    <td class="text-end small"><?= format_rupiah($it['unit_price_snapshot']) ?></td>
                                    <td class="text-end pe-4 fw-semibold"><?= format_rupiah($sub) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="3" class="text-end">Total Pembayaran</th>
                                <th class="text-end pe-4 fs-5 text-brand"><?= format_rupiah($order['total_amount']) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h5 class="h6 fw-bold mb-0">Informasi Pemesan</h5>
            </div>
            <div class="card-body px-4">
                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <div class="text-muted">Nama Pemesan</div>
                        <div class="fw-semibold"><?= e($order['customer_name']) ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Nomor HP</div>
                        <div class="fw-semibold"><?= e($order['customer_phone']) ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Tipe Pesanan</div>
                        <div class="fw-semibold"><?= e(order_type_label($order['order_type'])) ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted">Meja / Alamat</div>
                        <div class="fw-semibold"><?= e($order['table_or_address']) ?></div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted">Catatan Umum</div>
                        <div class="fw-semibold"><?= e($order['notes'] ?: '-') ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Panel Aksi Status & Riwayat Log -->
    <div class="col-12 col-lg-5">
        <?php if ($admin && !empty($nextStatuses)): ?>
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h5 class="h6 fw-bold mb-0"><i class="bi bi-arrow-repeat text-brand me-2"></i>Perbarui Status Pesanan</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="orders.php" class="needs-validation" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                        <input type="hidden" name="redirect_to" value="order_detail.php?id=<?= (int) $order['id'] ?>">

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Status Selanjutnya</label>
                            <select name="new_status" class="form-select" required>
                                <?php foreach ($nextStatuses as $ns):
                                    $nMeta = order_status_meta($ns);
                                ?>
                                    <option value="<?= e($ns) ?>"><?= e($nMeta['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Catatan Perubahan (Opsional)</label>
                            <input type="text" name="status_note" class="form-control" placeholder="misal: Pesanan sedang dimasak oleh chef">
                        </div>

                        <button type="submit" class="btn btn-brand w-100 rounded-3 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan Status
                        </button>
                    </form>
                </div>
            </div>
        <?php elseif (!$admin && $order['status'] === 'pending'): ?>
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-2">Batalkan Pesanan?</h6>
                    <p class="small text-muted mb-3">Pesanan masih berstatus menunggu konfirmasi sehingga Anda masih dapat membatalkannya.</p>
                    <form method="POST" action="orders.php">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="cancel_order">
                        <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                        <input type="hidden" name="redirect_to" value="order_detail.php?id=<?= (int) $order['id'] ?>">
                        <button type="submit" class="btn btn-outline-danger w-100 rounded-3">
                            <i class="bi bi-x-circle me-1"></i> Batalkan Pesanan
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- Timeline Log Status -->
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h5 class="h6 fw-bold mb-0"><i class="bi bi-clock-history text-brand me-2"></i>Riwayat Status Pesanan</h5>
            </div>
            <div class="card-body p-4">
                <?php if (empty($logs)): ?>
                    <p class="small text-muted mb-0">Belum ada riwayat status.</p>
                <?php else: ?>
                    <ul class="timeline list-unstyled mb-0">
                        <?php foreach ($logs as $lg):
                            $lMeta = order_status_meta($lg['status']);
                        ?>
                            <li class="timeline-item pb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge bg-<?= e($lMeta['badge']) ?> rounded-pill"><?= e($lMeta['label']) ?></span>
                                    <small class="text-muted" style="font-size: 0.72rem;"><?= date('d M Y H:i', strtotime($lg['changed_at'])) ?></small>
                                </div>
                                <div class="small text-dark"><?= e($lg['note'] ?: '-') ?></div>
                                <?php if (!empty($lg['actor_name'])): ?>
                                    <div class="text-muted" style="font-size: 0.72rem;">Oleh: <?= e($lg['actor_name']) ?></div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
