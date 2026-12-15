# WaregPol — Sistem Pemesanan Makanan (Food Ordering)

Aplikasi web pemesanan makanan untuk mengelola **menu**, **kategori**, **pemesanan**, dan **status pesanan**. Dibangun menggunakan **HTML, CSS, Bootstrap 5, JavaScript, PHP Native, dan MySQL** sesuai seluruh persyaratan teknis.

---

## Fitur Utama

1. **Autentikasi & Keamanan**
   - Login, Registrasi Pelanggan, dan Logout berbasis PHP Session (`session_regenerate_id(true)`).
   - Hashing password menggunakan `password_hash()` dan verifikasi menggunakan `password_verify()`.
   - Seluruh query database menggunakan **Prepared Statements (PDO)** untuk mencegah SQL Injection.
   - Perlindungan CSRF token pada seluruh form POST dan escaping output (`htmlspecialchars`) untuk mencegah XSS.
   - Pembatasan akses berbasis peran (*Role-Based Access Control*): **Administrator** dan **Pelanggan**.
2. **Halaman Dashboard**
   - Menampilkan statistik real-time dari database: Pesanan Aktif, Pendapatan Selesai, Menu Tersedia, Kategori Aktif, ringkasan status pesanan, serta daftar pesanan terbaru.
3. **CRUD Kategori Menu (`categories.php`)**
   - Tambah, lihat, edit, hapus kategori, serta pencarian dan filter status aktif/nonaktif.
   - Validasi proteksi penghapusan jika kategori masih memiliki menu terkait.
4. **CRUD Menu Makanan (`menus.php`)**
   - Tambah, lihat, edit, hapus menu, toggle cepat ketersediaan (`Tersedia`/`Habis`), dukungan upload gambar (JPG/PNG/WEBP maks 2MB) atau URL gambar, serta pencarian dan filter kategori/stok.
5. **Pemesanan Makanan Interaktif (`order_create.php`)**
   - Katalog menu responsif dengan pencarian & filter kategori real-time menggunakan JavaScript.
   - Keranjang belanja interaktif (tambah/kurang jumlah, hapus item, catatan per item, perhitungan total otomatis).
   - Validasi form sisi client (JavaScript) dan sisi server (PHP), penyimpanan transaksi atomik dengan *snapshot* harga item.
6. **Manajemen & Pelacakan Status Pesanan (`orders.php` & `order_detail.php`)**
   - Pencarian berdasarkan nomor pesanan/nama pemesan, filter status & tipe pesanan (`Dine-In`, `Takeaway`, `Delivery`).
   - Pembaruan status pesanan bertahap (`Pending` → `Confirmed` → `Preparing` → `Ready` → `Completed`, atau `Cancelled`) lengkap dengan progress tracker visual dan riwayat log perubahan status.

---

## Struktur Folder

```text
food-ordering/
├── assets/
│   ├── css/
│   │   └── style.css          # Custom styling melengkapi Bootstrap 5
│   └── js/
│       └── app.js             # Validasi form, modal CRUD, filter katalog & keranjang
├── config/
│   └── database.php           # Koneksi MySQL menggunakan PDO (Prepared Statements)
├── database/
│   └── food_ordering.sql      # Skema tabel & data awal (siap impor ke MySQL)
├── includes/
│   ├── auth.php               # Helper sesi, autentikasi, CSRF, XSS, & utilitas
│   ├── header.php             # Layout responsif sidebar, mobile offcanvas, & topbar
│   └── footer.php             # Penutup layout & script Bootstrap 5
├── uploads/                   # Direktori penyimpanan gambar menu yang diunggah
├── index.php                  # Redirect otomatis ke dashboard / login
├── login.php                  # Halaman Login
├── register.php               # Halaman Registrasi Pelanggan
├── logout.php                 # Proses Logout
├── dashboard.php              # Halaman Dashboard
├── categories.php             # CRUD Kategori Menu + Pencarian
├── menus.php                  # CRUD Menu Makanan + Pencarian & Filter
├── order_create.php           # Halaman Pemesanan Makanan & Keranjang
├── orders.php                 # Daftar & Manajemen Pesanan + Pencarian
├── order_detail.php           # Detail Pesanan, Stepper Status, & Riwayat Log
└── README.md                  # Dokumentasi instalasi & penggunaan
```

---

## Petunjuk Instalasi (XAMPP / Laragon)

### Prasyarat
- PHP **8.0+** (disarankan PHP 8.1 / 8.2 / 8.3) dengan ekstensi `pdo_mysql` dan `fileinfo` aktif.
- MySQL **5.7+** atau **8.0+** / MariaDB.
- Web Server Apache (misal melalui **XAMPP** atau **Laragon**).

### Langkah Instalasi
1. **Salin Folder Proyek**
   - Untuk **XAMPP**: salin folder `food-ordering` ke `C:\xampp\htdocs\food-ordering`.
   - Untuk **Laragon**: salin folder `food-ordering` ke `C:\laragon\www\food-ordering`.
2. **Jalankan Apache & MySQL**
   - Buka XAMPP Control Panel / Laragon, lalu klik **Start** pada **Apache** dan **MySQL**.
3. **Impor Database MySQL**
   - Buka `http://localhost/phpmyadmin`.
   - Klik tab **Import**, pilih file `database/food_ordering.sql`, lalu klik **Go / Import**.
   - Database `food_ordering_db` beserta seluruh tabel dan data contoh akan otomatis dibuat.
4. **Sesuaikan Konfigurasi Database (jika perlu)**
   - Buka `config/database.php` dan sesuaikan `DB_HOST`, `DB_USER`, `DB_PASS`, atau `DB_NAME` jika MySQL lokal Anda menggunakan password berbeda.
   - Default konfigurasi: Host `127.0.0.1`, User `root`, Password kosong (`""`), Database `food_ordering_db`.
5. **Akses Aplikasi di Browser**
   - Buka `http://localhost/food-ordering/` di browser Anda.

---

## Akun Demo untuk Pengujian

| Peran | Username | Password | Hak Akses |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin` | `password` | Dashboard penuh, CRUD Kategori, CRUD Menu, Kelola & Update Status Pesanan, Pesan Makanan |
| **Pelanggan** | `pelanggan` | `password` | Dashboard pelanggan, Pesan Makanan, Lihat & Lacak Riwayat Pesanan sendiri |

> Anda juga dapat membuat akun pelanggan baru melalui halaman **Daftar Pelanggan** (`register.php`).

---

## Checklist Kelengkapan Pengumpulan UAS

- [x] Source code aplikasi PHP Native + Bootstrap 5 + JS (`food-ordering/`)
- [x] File Database MySQL (`database/food_ordering.sql`)
- [x] File `README.md` (petunjuk instalasi & penggunaan)
- [ ] Screenshot halaman Login dan Dashboard *(ambil setelah dijalankan di localhost)*
- [ ] Screenshot proses CRUD (tambah, edit, hapus) *(ambil setelah dijalankan di localhost)*
- [ ] Screenshot hasil pengujian aplikasi *(ambil setelah dijalankan di localhost)*
- [ ] Video demonstrasi aplikasi (3–5 menit)
- [ ] Kemas sesuai format nama file: `UAS_PemrogramanWeb_NIM_Nama.zip`, `.sql`, dan `.pdf`
