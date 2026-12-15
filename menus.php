<?php
require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = getDB();

/**
 * Helper upload gambar menu (opsional) dengan validasi tipe & ukuran file.
 */
function handle_menu_image_upload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }

    $maxBytes = 2 * 1024 * 1024; // 2MB
    if (($file['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('Ukuran gambar maksimal 2 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WEBP.');
    }

    $uploadDir = __DIR__ . '/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'menu_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $dest = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Gagal menyimpan file gambar.');
    }

    return 'uploads/' . $filename;
}

// Handle POST Actions: Create, Update, Toggle Availability, Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name        = trim($_POST['name'] ?? '');
        $categoryId  = (int) ($_POST['category_id'] ?? 0);
        $price       = (float) ($_POST['price'] ?? -1);
        $description = trim($_POST['description'] ?? '');
        $imageUrl    = trim($_POST['image_url'] ?? '');
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;

        if ($name === '' || $categoryId <= 0 || $price < 0) {
            set_flash('danger', 'Nama menu, kategori, dan harga valid wajib diisi.');
        } else {
            try {
                if (!empty($_FILES['image_file']['name'])) {
                    $uploaded = handle_menu_image_upload($_FILES['image_file']);
                    if ($uploaded !== null) {
                        $imageUrl = $uploaded;
                    }
                }
                $stmt = $pdo->prepare(
                    'INSERT INTO menus (category_id, name, description, price, image_url, is_available)
                     VALUES (:cat, :name, :desc, :price, :img, :avail)'
                );
                $stmt->execute([
                    ':cat'   => $categoryId,
                    ':name'  => $name,
                    ':desc'  => $description !== '' ? $description : null,
                    ':price' => $price,
                    ':img'   => $imageUrl !== '' ? $imageUrl : null,
                    ':avail' => $isAvailable,
                ]);
                set_flash('success', 'Menu "' . $name . '" berhasil ditambahkan.');
            } catch (Throwable $e) {
                set_flash('danger', 'Gagal menambah menu: ' . $e->getMessage());
            }
        }
        header('Location: menus.php');
        exit;
    }

    if ($action === 'update') {
        $id          = (int) ($_POST['id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $categoryId  = (int) ($_POST['category_id'] ?? 0);
        $price       = (float) ($_POST['price'] ?? -1);
        $description = trim($_POST['description'] ?? '');
        $imageUrl    = trim($_POST['image_url'] ?? '');
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;

        if ($id <= 0 || $name === '' || $categoryId <= 0 || $price < 0) {
            set_flash('danger', 'Data pembaruan menu tidak valid.');
        } else {
            try {
                if (!empty($_FILES['image_file']['name'])) {
                    $uploaded = handle_menu_image_upload($_FILES['image_file']);
                    if ($uploaded !== null) {
                        $imageUrl = $uploaded;
                    }
                }
                $stmt = $pdo->prepare(
                    'UPDATE menus
                     SET category_id = :cat, name = :name, description = :desc, price = :price, image_url = :img, is_available = :avail
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':cat'   => $categoryId,
                    ':name'  => $name,
                    ':desc'  => $description !== '' ? $description : null,
                    ':price' => $price,
                    ':img'   => $imageUrl !== '' ? $imageUrl : null,
                    ':avail' => $isAvailable,
                    ':id'    => $id,
                ]);
                set_flash('success', 'Menu "' . $name . '" berhasil diperbarui.');
            } catch (Throwable $e) {
                set_flash('danger', 'Gagal memperbarui menu: ' . $e->getMessage());
            }
        }
        header('Location: menus.php');
        exit;
    }

    if ($action === 'toggle_availability') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE menus SET is_available = IF(is_available = 1, 0, 1) WHERE id = :id');
            $stmt->execute([':id' => $id]);
            set_flash('success', 'Status ketersediaan menu berhasil diubah.');
        }
        header('Location: menus.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM menus WHERE id = :id');
            $stmt->execute([':id' => $id]);
            set_flash('success', 'Menu berhasil dihapus.');
        }
        header('Location: menus.php');
        exit;
    }
}

// Ambil daftar kategori untuk dropdown
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

// Search & Filter (Read)
$search     = trim($_GET['q'] ?? '');
$catFilter  = (int) ($_GET['category_id'] ?? 0);
$availFilter = $_GET['available'] ?? '';

$sql = 'SELECT m.*, c.name AS category_name
        FROM menus m
        JOIN categories c ON c.id = m.category_id
        WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (m.name LIKE :q1 OR m.description LIKE :q2 OR c.name LIKE :q3)';
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
    $params[':q3'] = '%' . $search . '%';
}
if ($catFilter > 0) {
    $sql .= ' AND m.category_id = :cat';
    $params[':cat'] = $catFilter;
}
if ($availFilter === '1' || $availFilter === '0') {
    $sql .= ' AND m.is_available = :avail';
    $params[':avail'] = (int) $availFilter;
}
$sql .= ' ORDER BY m.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$menus = $stmt->fetchAll();

$pageTitle   = 'Kelola Menu — WaregPol Food Ordering';
$pageHeading = 'Manajemen Menu Makanan';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <form method="GET" action="menus.php" class="d-flex flex-wrap gap-2 flex-grow-1">
        <div class="input-group" style="max-width: 280px;">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Cari nama menu...">
        </div>
        <select name="category_id" class="form-select" style="width: auto;">
            <option value="0">Semua Kategori</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $catFilter === (int) $c['id'] ? 'selected' : '' ?>>
                    <?= e($c['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="available" class="form-select" style="width: auto;">
            <option value="">Semua Stok</option>
            <option value="1" <?= $availFilter === '1' ? 'selected' : '' ?>>Tersedia</option>
            <option value="0" <?= $availFilter === '0' ? 'selected' : '' ?>>Habis</option>
        </select>
        <button type="submit" class="btn btn-dark">Filter</button>
        <?php if ($search !== '' || $catFilter > 0 || $availFilter !== ''): ?>
            <a href="menus.php" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <button type="button" class="btn btn-brand rounded-pill px-4 flex-shrink-0" data-bs-toggle="modal" data-bs-target="#addMenuModal">
        <i class="bi bi-plus-lg me-1"></i> Tambah Menu
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-muted">
                    <tr>
                        <th class="ps-4">Menu</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Ketersediaan</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($menus)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-egg-fried fs-2 d-block mb-2 opacity-50"></i>
                                Tidak ada menu ditemukan.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($menus as $m): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?= e($m['image_url'] ?: 'https://placehold.co/120x120/fde2e4/e63946?text=Menu') ?>"
                                             alt="<?= e($m['name']) ?>"
                                             class="rounded-3 object-fit-cover flex-shrink-0 border"
                                             style="width: 54px; height: 54px;">
                                        <div>
                                            <div class="fw-semibold"><?= e($m['name']) ?></div>
                                            <div class="text-muted small text-truncate" style="max-width: 300px;">
                                                <?= e($m['description'] ?: 'Tidak ada deskripsi') ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark border rounded-pill"><?= e($m['category_name']) ?></span></td>
                                <td class="fw-bold text-brand"><?= format_rupiah($m['price']) ?></td>
                                <td>
                                    <form method="POST" action="menus.php" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="toggle_availability">
                                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                        <button type="submit" class="btn btn-sm rounded-pill <?= $m['is_available'] ? 'btn-success-subtle text-success border border-success-subtle' : 'btn-secondary-subtle text-secondary border' ?>" title="Klik untuk ubah ketersediaan">
                                            <i class="bi <?= $m['is_available'] ? 'bi-check-circle-fill' : 'bi-slash-circle' ?> me-1"></i>
                                            <?= $m['is_available'] ? 'Tersedia' : 'Habis' ?>
                                        </button>
                                    </form>
                                </td>
                                <td class="text-end pe-4 text-nowrap">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary rounded-pill me-1 btn-edit-menu"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editMenuModal"
                                            data-id="<?= (int) $m['id'] ?>"
                                            data-category="<?= (int) $m['category_id'] ?>"
                                            data-name="<?= e($m['name']) ?>"
                                            data-description="<?= e($m['description'] ?? '') ?>"
                                            data-price="<?= e($m['price']) ?>"
                                            data-image="<?= e($m['image_url'] ?? '') ?>"
                                            data-available="<?= (int) $m['is_available'] ?>">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </button>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger rounded-pill btn-delete-menu"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteMenuModal"
                                            data-id="<?= (int) $m['id'] ?>"
                                            data-name="<?= e($m['name']) ?>">
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Menu -->
<div class="modal fade" id="addMenuModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="menus.php" enctype="multipart/form-data" class="modal-content border-0 shadow rounded-4 needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Tambah Menu Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Nama Menu</label>
                    <input type="text" name="name" class="form-control" required minlength="2" maxlength="120" placeholder="misal: Ayam Geprek Sambal Matah">
                    <div class="invalid-feedback">Nama menu wajib diisi (min. 2 karakter).</div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Kategori</label>
                        <select name="category_id" class="form-select" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Pilih kategori menu.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Harga (Rp)</label>
                        <input type="number" name="price" class="form-control" required min="0" step="500" placeholder="25000">
                        <div class="invalid-feedback">Masukkan harga yang valid (>= 0).</div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Deskripsi</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Deskripsi singkat hidangan..."></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">URL Gambar (Opsional)</label>
                    <input type="url" name="image_url" class="form-control" placeholder="https://...">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Atau Upload Gambar (JPG/PNG/WEBP, maks 2MB)</label>
                    <input type="file" name="image_file" class="form-control" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_available" id="addMenuAvail" checked>
                    <label class="form-check-label small fw-semibold" for="addMenuAvail">Tersedia untuk dipesan</label>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-brand rounded-pill px-4">Simpan Menu</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Menu -->
<div class="modal fade" id="editMenuModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="menus.php" enctype="multipart/form-data" class="modal-content border-0 shadow rounded-4 needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editMenuId">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Menu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Nama Menu</label>
                    <input type="text" name="name" id="editMenuName" class="form-control" required minlength="2" maxlength="120">
                    <div class="invalid-feedback">Nama menu wajib diisi.</div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Kategori</label>
                        <select name="category_id" id="editMenuCategory" class="form-select" required>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Harga (Rp)</label>
                        <input type="number" name="price" id="editMenuPrice" class="form-control" required min="0" step="500">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Deskripsi</label>
                    <textarea name="description" id="editMenuDesc" class="form-control" rows="2"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">URL / Path Gambar</label>
                    <input type="text" name="image_url" id="editMenuImage" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Ganti dengan Upload Gambar Baru (Opsional)</label>
                    <input type="file" name="image_file" class="form-control" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_available" id="editMenuAvail">
                    <label class="form-check-label small fw-semibold" for="editMenuAvail">Tersedia untuk dipesan</label>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4">Perbarui</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Hapus Menu -->
<div class="modal fade" id="deleteMenuModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form method="POST" action="menus.php" class="modal-content border-0 shadow rounded-4">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="deleteMenuId">
            <div class="modal-body text-center p-4">
                <div class="text-danger fs-1 mb-2"><i class="bi bi-exclamation-triangle-fill"></i></div>
                <h6 class="fw-bold">Hapus Menu?</h6>
                <p class="small text-muted mb-3">Anda yakin ingin menghapus menu <strong id="deleteMenuName"></strong>?</p>
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-3">Ya, Hapus</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
