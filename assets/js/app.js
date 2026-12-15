/**
 * WaregPol Food Ordering — Client-side Validation & Interactive UI
 */
document.addEventListener('DOMContentLoaded', () => {
    // -------------------------------------------------------------------------
    // 1. Bootstrap 5 Client-Side Form Validation
    // -------------------------------------------------------------------------
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            // Validasi khusus kecocokan password pada halaman registrasi
            if (form.id === 'registerForm') {
                const pass = form.querySelector('#password');
                const confirm = form.querySelector('#confirm_password');
                if (pass && confirm) {
                    if (pass.value !== confirm.value) {
                        confirm.setCustomValidity('Password tidak cocok');
                    } else {
                        confirm.setCustomValidity('');
                    }
                }
            }

            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // -------------------------------------------------------------------------
    // 2. Toggle Visibilitas Password & Tombol Isi Akun Demo (Login)
    // -------------------------------------------------------------------------
    document.querySelectorAll('.toggle-password').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.querySelector(btn.dataset.target);
            if (!target) return;
            const isPassword = target.type === 'password';
            target.type = isPassword ? 'text' : 'password';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    });

    document.querySelectorAll('.fill-demo').forEach((btn) => {
        btn.addEventListener('click', () => {
            const idInput = document.getElementById('identifier');
            const pwInput = document.getElementById('password');
            if (idInput) idInput.value = btn.dataset.user || '';
            if (pwInput) pwInput.value = btn.dataset.pass || '';
        });
    });

    // -------------------------------------------------------------------------
    // 3. Auto-dismiss Flash Alert
    // -------------------------------------------------------------------------
    document.querySelectorAll('[data-auto-dismiss]').forEach((el) => {
        const delay = parseInt(el.dataset.autoDismiss, 10) || 5000;
        setTimeout(() => {
            const alertInstance = bootstrap.Alert.getOrCreateInstance(el);
            alertInstance.close();
        }, delay);
    });

    // -------------------------------------------------------------------------
    // 4. Populate Modal CRUD Kategori, Menu, dan Pesanan
    // -------------------------------------------------------------------------
    document.querySelectorAll('.btn-edit-category').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('editCatId').value = btn.dataset.id || '';
            document.getElementById('editCatName').value = btn.dataset.name || '';
            document.getElementById('editCatDesc').value = btn.dataset.description || '';
            document.getElementById('editCatStatus').value = btn.dataset.status || 'active';
        });
    });

    document.querySelectorAll('.btn-delete-category').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('deleteCatId').value = btn.dataset.id || '';
            document.getElementById('deleteCatName').textContent = btn.dataset.name || '';
        });
    });

    document.querySelectorAll('.btn-edit-menu').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('editMenuId').value = btn.dataset.id || '';
            document.getElementById('editMenuCategory').value = btn.dataset.category || '';
            document.getElementById('editMenuName').value = btn.dataset.name || '';
            document.getElementById('editMenuDesc').value = btn.dataset.description || '';
            document.getElementById('editMenuPrice').value = btn.dataset.price || '0';
            document.getElementById('editMenuImage').value = btn.dataset.image || '';
            document.getElementById('editMenuAvail').checked = btn.dataset.available === '1';
        });
    });

    document.querySelectorAll('.btn-delete-menu').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('deleteMenuId').value = btn.dataset.id || '';
            document.getElementById('deleteMenuName').textContent = btn.dataset.name || '';
        });
    });

    document.querySelectorAll('.btn-delete-order').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('deleteOrderId').value = btn.dataset.id || '';
            document.getElementById('deleteOrderNumber').textContent = btn.dataset.number || '';
        });
    });

    // -------------------------------------------------------------------------
    // 5. Katalog Menu & Keranjang Interaktif (order_create.php)
    // -------------------------------------------------------------------------
    const catalogSearch = document.getElementById('menuCatalogSearch');
    const categoryPills = document.getElementById('categoryFilterPills');
    const catalogItems = document.querySelectorAll('.menu-catalog-item');
    const emptySearchState = document.getElementById('emptySearchState');

    let selectedCategory = 'all';

    function filterMenuCatalog() {
        if (!catalogItems.length) return;
        const keyword = (catalogSearch ? catalogSearch.value : '').trim().toLowerCase();
        let visibleCount = 0;

        catalogItems.forEach((item) => {
            const matchCategory = selectedCategory === 'all' || item.dataset.category === selectedCategory;
            const matchKeyword = keyword === '' || (item.dataset.name || '').includes(keyword);
            const show = matchCategory && matchKeyword;
            item.classList.toggle('d-none', !show);
            if (show) visibleCount++;
        });

        if (emptySearchState) {
            emptySearchState.classList.toggle('d-none', visibleCount > 0);
        }
    }

    if (catalogSearch) {
        catalogSearch.addEventListener('input', filterMenuCatalog);
    }

    if (categoryPills) {
        categoryPills.querySelectorAll('button[data-category]').forEach((pill) => {
            pill.addEventListener('click', () => {
                categoryPills.querySelectorAll('button').forEach((b) => {
                    b.classList.remove('btn-brand', 'active');
                    b.classList.add('btn-outline-secondary');
                });
                pill.classList.remove('btn-outline-secondary');
                pill.classList.add('btn-brand', 'active');
                selectedCategory = pill.dataset.category || 'all';
                filterMenuCatalog();
            });
        });
    }

    // Shopping Cart State
    const cartContainer = document.getElementById('cartItemsContainer');
    const cartTotalDisplay = document.getElementById('cartTotalDisplay');
    const cartBadgeCount = document.getElementById('cartBadgeCount');
    const cartPayloadInput = document.getElementById('cartPayloadInput');
    const checkoutForm = document.getElementById('checkoutForm');
    const cartValidationAlert = document.getElementById('cartValidationAlert');
    const orderTypeSelect = document.getElementById('orderTypeSelect');
    const locationLabel = document.getElementById('locationLabel');
    const locationInput = document.getElementById('locationInput');

    const cart = new Map();

    function formatRupiah(amount) {
        return 'Rp ' + Math.round(amount).toLocaleString('id-ID');
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function renderCart() {
        if (!cartContainer) return;

        let totalQty = 0;
        let totalAmount = 0;
        const payload = [];

        if (cart.size === 0) {
            cartContainer.innerHTML = `
                <div class="text-center py-4 text-muted small" id="cartEmptyText">
                    <i class="bi bi-bag fs-2 d-block mb-2 opacity-50"></i>
                    Keranjang masih kosong.<br>Klik <strong>+ Tambah</strong> pada menu di samping.
                </div>`;
        } else {
            let html = '<div class="d-flex flex-column gap-2">';
            cart.forEach((item) => {
                totalQty += item.qty;
                totalAmount += item.price * item.qty;
                payload.push({ id: item.id, qty: item.qty, notes: item.notes });

                html += `
                    <div class="cart-item-row" data-cart-id="${item.id}">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div>
                                <div class="fw-semibold small text-dark">${escapeHtml(item.name)}</div>
                                <div class="text-brand fw-semibold" style="font-size: 0.78rem;">${formatRupiah(item.price)}</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-link text-danger p-0 cart-remove-btn" data-id="${item.id}" title="Hapus item">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2 mt-2">
                            <div class="input-group input-group-sm" style="width: 104px;">
                                <button class="btn btn-outline-secondary cart-dec-btn" type="button" data-id="${item.id}">-</button>
                                <input type="text" class="form-control text-center fw-semibold bg-white" value="${item.qty}" readonly>
                                <button class="btn btn-outline-secondary cart-inc-btn" type="button" data-id="${item.id}">+</button>
                            </div>
                            <div class="fw-bold small">${formatRupiah(item.price * item.qty)}</div>
                        </div>
                        <input type="text" class="form-control form-control-sm mt-2 cart-note-input" data-id="${item.id}" value="${escapeHtml(item.notes)}" placeholder="Catatan item (misal: pedas sedang)" maxlength="255">
                    </div>`;
            });
            html += '</div>';
            cartContainer.innerHTML = html;

            // Bind tombol +, -, hapus, dan catatan
            cartContainer.querySelectorAll('.cart-inc-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = parseInt(btn.dataset.id, 10);
                    const item = cart.get(id);
                    if (item && item.qty < 99) {
                        item.qty += 1;
                        renderCart();
                    }
                });
            });

            cartContainer.querySelectorAll('.cart-dec-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = parseInt(btn.dataset.id, 10);
                    const item = cart.get(id);
                    if (item) {
                        item.qty -= 1;
                        if (item.qty <= 0) cart.delete(id);
                        renderCart();
                    }
                });
            });

            cartContainer.querySelectorAll('.cart-remove-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = parseInt(btn.dataset.id, 10);
                    cart.delete(id);
                    renderCart();
                });
            });

            cartContainer.querySelectorAll('.cart-note-input').forEach((input) => {
                input.addEventListener('input', () => {
                    const id = parseInt(input.dataset.id, 10);
                    const item = cart.get(id);
                    if (item) {
                        item.notes = input.value;
                        if (cartPayloadInput) {
                            const updatedPayload = Array.from(cart.values()).map((it) => ({
                                id: it.id,
                                qty: it.qty,
                                notes: it.notes,
                            }));
                            cartPayloadInput.value = JSON.stringify(updatedPayload);
                        }
                    }
                });
            });
        }

        if (cartBadgeCount) cartBadgeCount.textContent = `${totalQty} item`;
        if (cartTotalDisplay) cartTotalDisplay.textContent = formatRupiah(totalAmount);
        if (cartPayloadInput) cartPayloadInput.value = JSON.stringify(payload);
        if (cartValidationAlert && cart.size > 0) cartValidationAlert.classList.add('d-none');
    }

    document.querySelectorAll('.btn-add-to-cart').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = parseInt(btn.dataset.id, 10);
            const name = btn.dataset.name || 'Menu';
            const price = parseFloat(btn.dataset.price || '0');

            if (cart.has(id)) {
                const existing = cart.get(id);
                if (existing.qty < 99) existing.qty += 1;
            } else {
                cart.set(id, { id, name, price, qty: 1, notes: '' });
            }
            renderCart();
        });
    });

    if (orderTypeSelect && locationLabel && locationInput) {
        orderTypeSelect.addEventListener('change', () => {
            const val = orderTypeSelect.value;
            if (val === 'dine_in') {
                locationLabel.textContent = 'Nomor Meja';
                locationInput.placeholder = 'Contoh: Meja 05';
            } else if (val === 'takeaway') {
                locationLabel.textContent = 'Waktu / Nama Pengambil';
                locationInput.placeholder = 'Contoh: Ambil di Kasir jam 12:30';
            } else {
                locationLabel.textContent = 'Alamat Pengantaran';
                locationInput.placeholder = 'Contoh: Jl. Teknik Kimia No. 12, Surabaya';
            }
        });
    }

    if (checkoutForm) {
        checkoutForm.addEventListener('submit', (event) => {
            if (cart.size === 0) {
                event.preventDefault();
                event.stopPropagation();
                if (cartValidationAlert) cartValidationAlert.classList.remove('d-none');
            }
        });
    }
});
