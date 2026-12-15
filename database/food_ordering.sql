-- ============================================================================
-- Database: food_ordering_db
-- Aplikasi: WaregPol - Sistem Pemesanan Makanan (Food Ordering)
-- Teknologi: PHP Native + MySQL (Prepared Statements PDO) + Bootstrap 5
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `food_ordering_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `food_ordering_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `order_status_logs`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `menus`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Tabel users (Autentikasi menggunakan password_hash() & password_verify())
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'customer') NOT NULL DEFAULT 'customer',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_username` (`username`),
  UNIQUE KEY `uk_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabel categories (Kategori Menu)
-- ----------------------------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabel menus (Daftar Menu Makanan & Minuman)
-- ----------------------------------------------------------------------------
CREATE TABLE `menus` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `image_url` VARCHAR(255) DEFAULT NULL,
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_menus_category` (`category_id`),
  KEY `idx_menus_available` (`is_available`),
  CONSTRAINT `fk_menus_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabel orders (Data Pesanan)
-- ----------------------------------------------------------------------------
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(32) NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `customer_name` VARCHAR(100) NOT NULL,
  `customer_phone` VARCHAR(30) NOT NULL,
  `order_type` ENUM('dine_in', 'takeaway', 'delivery') NOT NULL DEFAULT 'dine_in',
  `table_or_address` VARCHAR(255) NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('pending', 'confirmed', 'preparing', 'ready', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_orders_number` (`order_number`),
  KEY `idx_orders_status` (`status`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_created` (`created_at`),
  CONSTRAINT `fk_orders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabel order_items (Detail Item Pesanan dengan Snapshot Harga)
-- ----------------------------------------------------------------------------
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `menu_id` INT UNSIGNED DEFAULT NULL,
  `menu_name_snapshot` VARCHAR(120) NOT NULL,
  `unit_price_snapshot` DECIMAL(12,2) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `item_notes` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  KEY `idx_order_items_menu` (`menu_id`),
  CONSTRAINT `fk_order_items_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_order_items_menu`
    FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Tabel order_status_logs (Riwayat Perubahan Status Pesanan)
-- ----------------------------------------------------------------------------
CREATE TABLE `order_status_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `status` ENUM('pending', 'confirmed', 'preparing', 'ready', 'completed', 'cancelled') NOT NULL,
  `note` VARCHAR(255) DEFAULT NULL,
  `updated_by` INT UNSIGNED DEFAULT NULL,
  `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status_logs_order` (`order_id`),
  CONSTRAINT `fk_status_logs_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_status_logs_user`
    FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA AWAL
-- Akun Demo (semua password: "password" di-hash dengan bcrypt/PASSWORD_DEFAULT)
--   Admin    : username = admin     | password = password
--   Customer : username = pelanggan | password = password
-- ============================================================================

INSERT INTO `users` (`id`, `name`, `username`, `email`, `password`, `role`) VALUES
(1, 'Administrator WaregPol', 'admin', 'admin@waregpol.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
(2, 'Rafi Pelanggan', 'pelanggan', 'pelanggan@waregpol.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');

INSERT INTO `categories` (`id`, `name`, `description`, `status`) VALUES
(1, 'Makanan Berat', 'Hidangan utama mengenyangkan khas Nusantara dan modern.', 'active'),
(2, 'Minuman', 'Aneka minuman segar, kopi, dan teh pilihan.', 'active'),
(3, 'Cemilan', 'Hidangan ringan untuk teman santai atau pembuka.', 'active'),
(4, 'Dessert', 'Pencuci mulut manis dan menyegarkan.', 'active');

INSERT INTO `menus` (`id`, `category_id`, `name`, `description`, `price`, `image_url`, `is_available`) VALUES
(1, 1, 'Nasi Goreng Spesial', 'Nasi goreng bumbu rempah dengan telur mata sapi, ayam suwir, dan kerupuk.', 28000.00, 'https://images.unsplash.com/photo-1603133872878-684f208fb84b?auto=format&fit=crop&w=600&q=80', 1),
(2, 1, 'Ayam Bakar Madu', 'Ayam panggang olesan madu murni disajikan dengan nasi hangat, lalapan, dan sambal terasi.', 35000.00, 'https://images.unsplash.com/photo-1598515214211-89d3c73ae83b?auto=format&fit=crop&w=600&q=80', 1),
(3, 1, 'Mie Ayam Bakso', 'Mie kenyal dengan topping ayam kecap gurih, sawi hijau, dan bakso sapi asli.', 24000.00, 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?auto=format&fit=crop&w=600&q=80', 1),
(4, 1, 'Sate Ayam Ponorogo', '10 tusuk sate ayam empuk dengan bumbu kacang halus dan lontong.', 32000.00, 'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?auto=format&fit=crop&w=600&q=80', 1),
(5, 2, 'Es Teh Lemon Segar', 'Teh pilihan dipadukan dengan perasan lemon segar dan es batu.', 12000.00, 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?auto=format&fit=crop&w=600&q=80', 1),
(6, 2, 'Es Kopi Susu Gula Aren', 'Espresso house blend dengan susu segar dan gula aren organik.', 22000.00, 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=600&q=80', 1),
(7, 3, 'Kentang Goreng Crispy', 'Kentang goreng renyah disajikan dengan saus sambal dan mayones.', 18000.00, 'https://images.unsplash.com/photo-1576107232684-1279f390859f?auto=format&fit=crop&w=600&q=80', 1),
(8, 3, 'Tahu Crispy Cabai Garam', 'Potongan tahu renyah ditumis dengan bawang putih dan cabai rawit.', 16000.00, 'https://images.unsplash.com/photo-1541592106381-b31e9677c0e5?auto=format&fit=crop&w=600&q=80', 1),
(9, 4, 'Pudding Cokelat Vla Vanilla', 'Pudding cokelat lembut dengan siraman vla vanilla homemade.', 15000.00, 'https://images.unsplash.com/photo-1563805042-7684c019e1cb?auto=format&fit=crop&w=600&q=80', 1),
(10, 4, 'Es Campur Nusantara', 'Perpaduan alpukat, nangka, kelapa muda, cincau, dan sirup cocopandan.', 20000.00, 'https://images.unsplash.com/photo-1551024709-8f23befc6f87?auto=format&fit=crop&w=600&q=80', 0);

INSERT INTO `orders` (`id`, `order_number`, `user_id`, `customer_name`, `customer_phone`, `order_type`, `table_or_address`, `notes`, `total_amount`, `status`) VALUES
(1, 'ORD-20261214-001', 2, 'Rafi Pelanggan', '081234567890', 'dine_in', 'Meja 04', 'Tolong sambal dipisah.', 78000.00, 'completed'),
(2, 'ORD-20261214-002', 2, 'Siti Rahmawati', '082198765432', 'takeaway', 'Ambil di Kasir', 'Tidak pedas untuk nasi goreng.', 62000.00, 'preparing'),
(3, 'ORD-20261214-003', 2, 'Budi Santoso', '085611223344', 'delivery', 'Jl. Teknik Kimia No. 12, Surabaya', 'Hubungi saat sudah di depan.', 62000.00, 'pending');

INSERT INTO `order_items` (`order_id`, `menu_id`, `menu_name_snapshot`, `unit_price_snapshot`, `quantity`, `item_notes`) VALUES
(1, 2, 'Ayam Bakar Madu', 35000.00, 1, 'Sambal dipisah'),
(1, 1, 'Nasi Goreng Spesial', 28000.00, 1, 'Pedas sedang'),
(1, 9, 'Pudding Cokelat Vla Vanilla', 15000.00, 1, NULL),
(2, 1, 'Nasi Goreng Spesial', 28000.00, 1, 'Tidak pedas'),
(2, 6, 'Es Kopi Susu Gula Aren', 22000.00, 1, 'Es sedikit'),
(2, 5, 'Es Teh Lemon Segar', 12000.00, 1, NULL),
(3, 4, 'Sate Ayam Ponorogo', 32000.00, 1, 'Bumbu kacang banyak'),
(3, 7, 'Kentang Goreng Crispy', 18000.00, 1, NULL),
(3, 5, 'Es Teh Lemon Segar', 12000.00, 1, NULL);

INSERT INTO `order_status_logs` (`order_id`, `status`, `note`, `updated_by`) VALUES
(1, 'pending', 'Pesanan dibuat oleh pelanggan.', 2),
(1, 'confirmed', 'Pesanan dikonfirmasi kasir.', 1),
(1, 'preparing', 'Dapur sedang menyiapkan pesanan.', 1),
(1, 'ready', 'Pesanan siap disajikan ke Meja 04.', 1),
(1, 'completed', 'Pesanan telah diterima pelanggan.', 1),
(2, 'pending', 'Pesanan dibuat oleh pelanggan.', 2),
(2, 'confirmed', 'Pesanan dikonfirmasi.', 1),
(2, 'preparing', 'Sedang dimasak di dapur.', 1),
(3, 'pending', 'Menunggu konfirmasi restoran.', 2);
