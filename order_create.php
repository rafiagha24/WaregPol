<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo  = getDB();
$user = current_user();

// Proses Checkout Pesanan (Create Order + Order Items + Status Log dalam 1 Transaksi)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $customerName   = trim($_POST['customer_name'] ?? '');
    $customerPhone  = trim($_POST['customer_phone'] ?? '');
    $orderType      = $_POST['order_type'] ?? 'dine_in';
    $tableOrAddress = trim($_POST['table_or_address'] ?? '');
    $notes          = trim($_POST['notes'] ?? '');
    $cartJson       = $_POST['cart_payload'] ?? '[]';

    if (!in_array($orderType, ['dine_in', 'takeaway', 'delivery'], true)) {
        $orderType = 'dine_in';
    }

    $cartItems = json_decode($cartJson, true);
    if (!is_array($cartItems) || empty($cartItems)) {
        set_flash('danger', 'Keranjang belanja masih kosong. Pilih minimal satu menu.');
        header('Location: order_create.php');
        exit;
    }

    if ($customerName === '' || $customerPhone === '' || $tableOrAddress === '') {
        set_flash('danger', 'Nama pemesan, nomor HP, dan nomor meja/alamat wajib diisi.');
        header('Location: order_create.php');
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Validasi menu & hitung total langsung dari database (anti manipulasi harga client)
        $menuStmt = $pdo->prepare('SELECT id, name, price, is_available FROM menus WHERE id = :id LIMIT 1');
        $validatedItems = [];
        $totalAmount = 0.0;

        foreach ($cartItems as $item) {
            $menuId = (int) ($item['id'] ?? 0);
            $qty    = (int) ($item['qty'] ?? 0);
            $itemNotes = trim((string) ($item['notes'] ?? ''));

            if ($menuId <= 0 || $qty <= 0 || $qty > 99) {
                continue;
            }

            $menuStmt->execute([':id' => $menuId]);
            $menuRow = $menuStmt->fetch();
            if (!$menuRow || (int) $menuRow['is_available'] !== 1) {
                throw new RuntimeException('Salah satu menu yang dipilih sudah tidak tersedia.');
            }

            $unitPrice = (float) $menuRow['price'];
            $totalAmount += $unitPrice * $qty;

            $validatedItems[] = [
                'menu_id'    => (int) $menuRow['id'],
                'name'       => $menuRow['name'],
                'unit_price' => $unitPrice,
                'quantity'   => $qty,
                'item_notes' => $itemNotes !== '' ? mb_substr($itemNotes, 0, 255) : null,
            ];
        }

        if (empty($validatedItems)) {
            throw new RuntimeException('Tidak ada item valid di keranjang.');
        }

        // Generate Nomor Pesanan Unik: ORD-YYYYMMDD-XXX
        $todayPrefix = 'ORD-' . date('Ymd') . '-';
        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE order_number LIKE :prefix');
        $countStmt->execute([':prefix' => $todayPrefix . '%']);
        $seq = ((int) $countStmt->fetchColumn()) + 1;
        $orderNumber = $todayPrefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);

        // Insert ke tabel orders
        $insertOrder = $pdo->prepare(
            'INSERT INTO orders (order_number, user_id, customer_name, customer_phone, order_type, table_or_address, notes, total_amount, status)
             VALUES (:num, :uid, :cname, :cphone, :otype, :loc, :notes, :total, :status)'
        );
        $insertOrder->execute([
            ':num'    => $orderNumber,
            ':uid'    => $user['id'],
            ':cname'  => $customerName,
            ':cphone' => $customerPhone,
            ':otype'  => $orderType,
            ':loc'    => $tableOrAddress,
            ':notes'  => $notes !== '' ? $notes : null,
            ':total'  => $totalAmount,
            ':status' => 'pending',
        ]);
        $orderId = (int) $pdo->lastInsertId();

        // Insert detail item pesanan (dengan snapshot nama & harga)
        $insertItem = $pdo->prepare(
            'INSERT INTO order_items (order_id, menu_id, menu_name_snapshot, unit_price_snapshot, quantity, item_notes)
             VALUES (:oid, :mid, :mname, :uprice, :qty, :inotes)'
        );
        foreach ($validatedItems as $vi) {
            $insertItem->execute([
                ':oid'    => $orderId,
                ':mid'    => $vi['menu_id'],
                ':mname'  => $vi['name'],
                ':uprice' => $vi['unit_price'],
                ':qty'    => $vi['quantity'],
                ':inotes' => $vi['item_notes'],
            ]);
        }

        // Insert log status awal
        $insertLog = $pdo->prepare(
            'INSERT INTO order_status_logs (order_id, status, note, updated_by)
             VALUES (:oid, :status, :note, :uid)'
        );
        $insertLog->execute([
            ':oid'    => $orderId,
            ':status' => 'pending',
            ':note'   => 'Pesanan baru dibuat oleh ' . $customerName . '.',
            ':uid'    => $user['id'],
        ]);

        $pdo->commit();
        set_flash('success', 'Pesanan ' . $orderNumber . ' berhasil dibuat! Pantau status pesanan Anda di bawah ini.');
        header('Location: order_detail.php?id=' . $orderId);
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', 'Gagal membuat pesanan: ' . $e->getMessage());
        header('Location: order_create.php');
        exit;
    }
}

// Ambil kategori aktif dan seluruh menu
$categories = $pdo->query("SELECT id, name FROM categories WHERE status = 'active' ORDER BY name ASC")->fetchAll();
$menus = $pdo->query(
    "SELECT m.*, c.name AS category_name
     FROM menus m
     JOIN categories c ON c.id = m.category_id
     WHERE c.status = 'active'
     ORDER BY m.is_available DESC, m.name ASC"
)->fetchAll();

$pageTitle   = 'Pesan Makanan — WaregPol Food Ordering';
$pageHeading = 'Pesan Makanan';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <!-- Katalog Menu -->
    <div class="col-12 col-xl-8">
        <!-- Search & Filter Kategori (Interaksi JavaScript real-time) -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body">
                <div class="row g-2 align-items-center">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" id="menuCatalogSearch" class="form-control" placeholder="Cari makanan atau minuman...">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex gap-1 flex-wrap justify-content-md-end" id="categoryFilterPills">
                            <button type="button" class="btn btn-sm btn-brand rounded-pill active" data-category="all">Semua</button>
                            <?php foreach ($categories as $cat): ?>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" data-category="<?= (int) $cat['id'] ?>">
                                    <?= e($cat['name']) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Grid Menu -->
        <div class="row g-3" id="menuCatalogGrid">
            <?php if (empty($menus)): ?>
                <div class="col-12">
                    <div class="alert alert-info rounded-4">Belum ada menu yang tersedia saat ini.</div>
                </div>
            <?php else: ?>
                <?php foreach ($menus as $m):
                    $avail = (int) $m['is_available'] === 1;
                ?>
                    <div class="col-12 col-sm-6 col-md-4 menu-catalog-item"
                         data-category="<?= (int) $m['category_id'] ?>"
                         data-name="<?= e(strtolower($m['name'] . ' ' . ($m['description'] ?? '') . ' ' . $m['category_name'])) ?>">
                        <div class="card menu-card border-0 shadow-sm rounded-4 h-100 overflow-hidden <?= !$avail ? 'opacity-75' : '' ?>">
                            <div class="position-relative">
                                <img src="<?= e($m['image_url'] ?: 'https://placehold.co/600x400/fde2e4/e63946?text=Menu') ?>"
                                     alt="<?= e($m['name']) ?>"
                                     class="card-img-top object-fit-cover"
                                     style="height: 155px;">
                                <span class="badge bg-dark bg-opacity-75 position-absolute top-0 start-0 m-2 rounded-pill small">
                                    <?= e($m['category_name']) ?>
                                </span>
                                <?php if (!$avail): ?>
                                    <span class="badge bg-danger position-absolute top-0 end-0 m-2 rounded-pill">Habis</span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body d-flex flex-column p-3">
                                <h6 class="fw-bold mb-1 text-dark"><?= e($m['name']) ?></h6>
                                <p class="text-muted small mb-3 flex-grow-1" style="font-size: 0.8rem;">
                                    <?= e($m['description'] ?: 'Hidangan lezat pilihan dapur WaregPol.') ?>
                                </p>
                                <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                    <span class="fw-bold text-brand"><?= format_rupiah($m['price']) ?></span>
                                    <?php if ($avail): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-brand rounded-pill px-3 btn-add-to-cart"
                                                data-id="<?= (int) $m['id'] ?>"
                                                data-name="<?= e($m['name']) ?>"
                                                data-price="<?= (float) $m['price'] ?>">
                                            <i class="bi bi-plus-lg"></i> Tambah
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" disabled>Habis</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div id="emptySearchState" class="text-center py-5 text-muted d-none">
            <i class="bi bi-search fs-2 d-block mb-2 opacity-50"></i>
            Menu yang Anda cari tidak ditemukan.
        </div>
    </div>

    <!-- Keranjang & Form Checkout -->
    <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 sticky-xl-top" style="top: 86px;">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                <h5 class="h6 fw-bold mb-0"><i class="bi bi-cart3 text-brand me-2"></i>Keranjang Pesanan</h5>
                <span class="badge bg-brand rounded-pill" id="cartBadgeCount">0 item</span>
            </div>
            <div class="card-body p-4">
                <div id="cartItemsContainer" class="mb-3">
                    <div class="text-center py-4 text-muted small" id="cartEmptyText">
                        <i class="bi bi-bag fs-2 d-block mb-2 opacity-50"></i>
                        Keranjang masih kosong.<br>Klik <strong>+ Tambah</strong> pada menu di samping.
                    </div>
                </div>

                <div class="border-top pt-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-semibold text-muted">Total Pembayaran</span>
                        <span class="fs-5 fw-bold text-brand" id="cartTotalDisplay">Rp 0</span>
                    </div>
                </div>

                <form method="POST" action="order_create.php" id="checkoutForm" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="cart_payload" id="cartPayloadInput" value="[]">

                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Nama Pemesan</label>
                        <input type="text" name="customer_name" class="form-control form-control-sm" value="<?= e($user['name']) ?>" required minlength="2">
                        <div class="invalid-feedback">Nama pemesan wajib diisi.</div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Nomor HP / WhatsApp</label>
                        <input type="tel" name="customer_phone" class="form-control form-control-sm" required pattern="^[0-9+\-\s]{8,20}$" placeholder="081234567890">
                        <div class="invalid-feedback">Masukkan nomor HP yang valid (8–20 digit).</div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1">Tipe Pesanan</label>
                        <select name="order_type" id="orderTypeSelect" class="form-select form-select-sm" required>
                            <option value="dine_in">Dine-In (Makan di Tempat)</option>
                            <option value="takeaway">Takeaway (Bawa Pulang)</option>
                            <option value="delivery">Delivery (Antar ke Alamat)</option>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold mb-1" id="locationLabel">Nomor Meja</label>
                        <input type="text" name="table_or_address" id="locationInput" class="form-control form-control-sm" required placeholder="Contoh: Meja 05">
                        <div class="invalid-feedback">Informasi lokasi/meja wajib diisi.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold mb-1">Catatan Pesanan (Opsional)</label>
                        <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Contoh: Sambal dipisah, minta sendok..."></textarea>
                    </div>

                    <div id="cartValidationAlert" class="alert alert-danger py-2 small d-none">
                        Pilih minimal 1 menu sebelum membuat pesanan.
                    </div>

                    <button type="submit" class="btn btn-brand w-100 fw-semibold rounded-3 py-2">
                        <i class="bi bi-check2-circle me-1"></i> Konfirmasi Pesanan
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
