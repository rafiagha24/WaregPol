<?php
require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo = getDB();

// Handle POST Actions: Create, Update, Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status      = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($name === '' || mb_strlen($name) < 2) {
            set_flash('danger', 'Nama kategori minimal 2 karakter.');
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO categories (name, description, status) VALUES (:name, :desc, :status)');
                $stmt->execute([
                    ':name'   => $name,
                    ':desc'   => $description !== '' ? $description : null,
                    ':status' => $status,
                ]);
                set_flash('success', 'Kategori "' . $name . '" berhasil ditambahkan.');
            } catch (PDOException $e) {
                set_flash('danger', 'Gagal menambahkan kategori. Nama kategori mungkin sudah digunakan.');
            }
        }
        header('Location: categories.php');
        exit;
    }

    if ($action === 'update') {
        $id          = (int) ($_POST['id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status      = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($id <= 0 || $name === '' || mb_strlen($name) < 2) {
            set_flash('danger', 'Data kategori tidak valid.');
        } else {
            try {
                $stmt = $pdo->prepare('UPDATE categories SET name = :name, description = :desc, status = :status WHERE id = :id');
                $stmt->execute([
                    ':name'   => $name,
                    ':desc'   => $description !== '' ? $description : null,
                    ':status' => $status,
                    ':id'     => $id,
                ]);
                set_flash('success', 'Kategori "' . $name . '" berhasil diperbarui.');
            } catch (PDOException $e) {
                set_flash('danger', 'Gagal memperbarui kategori. Nama kategori mungkin sudah digunakan.');
            }
        }
        header('Location: categories.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $check = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE category_id = :id');
            $check->execute([':id' => $id]);
            if ((int) $check->fetchColumn() > 0) {
                set_flash('warning', 'Kategori tidak dapat dihapus karena masih memiliki menu terkait. Pindahkan atau hapus menu terlebih dahulu.');
            } else {
                $stmt = $pdo->prepare('DELETE FROM categories WHERE id = :id');
                $stmt->execute([':id' => $id]);
                set_flash('success', 'Kategori berhasil dihapus.');
            }
        }
        header('Location: categories.php');
        exit;
    }
}

// Search & Filter (Read)
$search = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$sql = 'SELECT c.*, (SELECT COUNT(*) FROM menus m WHERE m.category_id = c.id) AS menu_count
        FROM categories c
        WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (c.name LIKE :q1 OR c.description LIKE :q2)';
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}
if (in_array($statusFilter, ['active', 'inactive'], true)) {
    $sql .= ' AND c.status = :status';
    $params[':status'] = $statusFilter;
}
$sql .= ' ORDER BY c.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$categories = $stmt->fetchAll();

$pageTitle   = 'Kelola Kategori — WaregPol Food Ordering';
$pageHeading = 'Manajemen Kategori Menu';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <form method="GET" action="categories.php" class="d-flex flex-wrap gap-2 flex-grow-1" style="max-width: 600px;">
        <div class="input-group flex-grow-1">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Cari nama atau deskripsi kategori...">
        </div>
        <select name="status" class="form-select" style="width: auto;">
            <option value="">Semua Status</option>
            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Aktif</option>
            <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <button type="submit" class="btn btn-dark">Cari</button>
        <?php if ($search !== '' || $statusFilter !== ''): ?>
            <a href="categories.php" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <button type="button" class="btn btn-brand rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
        <i class="bi bi-plus-lg me-1"></i> Tambah Kategori
    </button>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-muted">
                    <tr>
                        <th class="ps-4">#</th>
                        <th>Nama Kategori</th>
                        <th>Deskripsi</th>
                        <th>Jumlah Menu</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-tags fs-2 d-block mb-2 opacity-50"></i>
                                Tidak ada kategori ditemukan.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categories as $idx => $cat): ?>
                            <tr>
                                <td class="ps-4 text-muted small"><?= $idx + 1 ?></td>
                                <td class="fw-semibold"><?= e($cat['name']) ?></td>
                                <td class="text-muted small"><?= e($cat['description'] ?: '-') ?></td>
                                <td>
                                    <span class="badge bg-light text-dark border rounded-pill"><?= (int) $cat['menu_count'] ?> menu</span>
                                </td>
                                <td>
                                    <?php if ($cat['status'] === 'active'): ?>
                                        <span class="badge bg-success-subtle text-success rounded-pill">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary rounded-pill me-1 btn-edit-category"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editCategoryModal"
                                            data-id="<?= (int) $cat['id'] ?>"
                                            data-name="<?= e($cat['name']) ?>"
                                            data-description="<?= e($cat['description'] ?? '') ?>"
                                            data-status="<?= e($cat['status']) ?>">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </button>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger rounded-pill btn-delete-category"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteCategoryModal"
                                            data-id="<?= (int) $cat['id'] ?>"
                                            data-name="<?= e($cat['name']) ?>">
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

<!-- Modal Tambah Kategori -->
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="categories.php" class="modal-content border-0 shadow rounded-4 needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Tambah Kategori Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Nama Kategori</label>
                    <input type="text" name="name" class="form-control" required minlength="2" maxlength="100" placeholder="misal: Minuman Dingin">
                    <div class="invalid-feedback">Nama kategori minimal 2 karakter.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Deskripsi</label>
                    <textarea name="description" class="form-control" rows="2" maxlength="255" placeholder="Deskripsi singkat kategori (opsional)"></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold small">Status</label>
                    <select name="status" class="form-select">
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-brand rounded-pill px-4">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Kategori -->
<div class="modal fade" id="editCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="categories.php" class="modal-content border-0 shadow rounded-4 needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editCatId">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Kategori</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Nama Kategori</label>
                    <input type="text" name="name" id="editCatName" class="form-control" required minlength="2" maxlength="100">
                    <div class="invalid-feedback">Nama kategori minimal 2 karakter.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Deskripsi</label>
                    <textarea name="description" id="editCatDesc" class="form-control" rows="2" maxlength="255"></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold small">Status</label>
                    <select name="status" id="editCatStatus" class="form-select">
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-pill px-4">Perbarui</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Hapus Kategori -->
<div class="modal fade" id="deleteCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form method="POST" action="categories.php" class="modal-content border-0 shadow rounded-4">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="deleteCatId">
            <div class="modal-body text-center p-4">
                <div class="text-danger fs-1 mb-2"><i class="bi bi-exclamation-triangle-fill"></i></div>
                <h6 class="fw-bold">Hapus Kategori?</h6>
                <p class="small text-muted mb-3">Anda yakin ingin menghapus kategori <strong id="deleteCatName"></strong>?</p>
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-3">Ya, Hapus</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
