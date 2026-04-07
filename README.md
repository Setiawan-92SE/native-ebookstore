# E-BookStore - Toko Buku Digital

Sistem manajemen toko buku digital dengan fitur lengkap untuk Admin, Seller, dan Buyer.

## Fitur Update & Perbaikan

### 1. Database Fixes

#### Tabel `categories` (Baru)
```sql
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_category_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

#### Kolom `description` pada tabel `orders` (Baru)
```sql
ALTER TABLE `orders` 
ADD COLUMN `description` TEXT DEFAULT NULL 
COMMENT 'Deskripsi/status pesanan dari penjual' 
AFTER `date`;
```

#### Seed Data Kategori
```sql
INSERT INTO `categories` (`name`) VALUES
('Novel'), ('Self-Help'), ('Teknologi'), ('Sejarah'), 
('Bisnis'), ('Fiksi'), ('Sains'), ('Pendidikan');
```

### 2. Perbaikan Data (Array → Database)

| File | Perubahan |
|------|----------|
| `register.php` | Pendaftaran user langsung ke database dengan `password_hash()` |
| `login.php` | Login menggunakan database dengan verifikasi password |
| `cart.php` | Checkout menyimpan pesanan ke tabel `orders` |
| `seller_dashboard.php` | Tambah/hapus buku dari database |
| `admin_dashboard.php` | Kelola kategori dan hapus buku dari database |

### 3. Fitur Baru Seller Dashboard

#### 3.1 Search & Filter Pesanan
- **Search**: Cari pesanan berdasarkan nama buyer, judul buku, atau ID pesanan
- **Filter Status**: Pending, Diproses, Selesai, Dibatalkan
- **Filter Buku**: Filter berdasarkan buku tertentu
- **Auto-search**: Tidak perlu tekan Enter, search otomatis setelah 400ms

#### 3.2 Update Status Pesanan
- Modal untuk mengubah status pesanan
- Input deskripsi/catatan pesanan
- Tombol "Ubah" pada setiap pesanan
- Status yang tersedia: `pending`, `processing`, `completed`, `cancelled`

#### 3.3 Buat Kategori Baru
- Seller bisa membuat kategori baru untuk bukunya
- Pilih opsi "Lainnya" saat menambah buku
- Panel manajemen kategori di sidebar

#### 3.4 Statistik Pending Orders
- Badge menampilkan jumlah pesanan pending
- Stat card terpisah untuk pesanan pending

### 4. Implementasi AJAX

Semua fitur utama menggunakan AJAX untuk pengalaman pengguna yang lebih smooth.

#### 4.1 Catalog (`catalog.php`)
| Fitur | Cara Kerja |
|-------|-----------|
| Search | Ketik untuk mencari (auto-trigger 400ms) |
| Filter Kategori | Klik tombol kategori |
| Sort | Dropdown dengan update instan |
| Render | JavaScript dynamic rendering |

#### 4.2 Admin Dashboard (`admin_dashboard.php`)
| Fitur | Endpoint AJAX |
|-------|--------------|
| Search Users | `type: 'users'` |
| Filter Role | `type: 'users'` |
| Search Books | `type: 'books'` |
| Tambah Kategori | `type: 'add_category'` |
| Hapus Kategori | `type: 'remove_category'` |
| Hapus Buku | `type: 'remove_book'` |

#### 4.3 Buyer Dashboard (`buyer_dashboard.php`)
- Auto-refresh pesanan setiap 30 detik
- Update statistik dinamis (total, selesai, pengeluaran)

#### 4.4 Cart (`cart.php`)
| Aksi | Method AJAX |
|------|-------------|
| Hapus Item | `type: 'remove'` |
| Checkout | `type: 'checkout'` |
| Load Cart | `type: 'load'` |

#### 4.5 Book Detail (`book_detail.php`)
- Tombol "Tambah ke Keranjang" dengan loading state
- Button berubah menjadi "✓ Ditambahkan" setelah sukses
- Toast notification

#### 4.6 Seller Dashboard (`seller_dashboard.php`)
| Aksi | Method |
|------|--------|
| Fetch Orders | `fetch_orders_ajax` |
| Update Order | `update_order_ajax` |
| Add Book | POST `add_book` |
| Remove Book | POST `remove_book` |
| Add Category | POST `add_category` |

### 5. API AJAX Structure

#### Endpoint Handler
Setiap halaman memiliki AJAX handler dengan format:
```php
if (isset($_POST['ajax_handler_key'])) {
    header('Content-Type: application/json');
    // Process request
    echo json_encode(['success' => true, 'data' => $data]);
    exit;
}
```

#### Response Format
```json
{
    "success": true,
    "message": "Pesan sukses",
    "data": {},
    "count": 10
}
```

### 6. Bug Fixes

1. **Update Status Pesanan**
   - Bug: Status tidak tersimpan ke database
   - Solusi: Redirect dengan parameter filter tersimpan

2. **Filter Pesanan Hilang**
   - Bug: Filter hilang setelah update status
   - Solusi: Hidden fields di form modal

3. **iterator_to_array() Error**
   - Bug: Fungsi tidak kompatibel dengan array assoc
   - Solusi: Menggunakan `array_column()` langsung

4. **Password Compatibility**
   - Bug: Password lama tidak ter-hash
   - Solusi: Dual verification (`password_verify` || plain text)

## Instalasi

### 1. Setup Database
```bash
# Import schema
mysql -u root -p ebookstore < database/ebookstore.sql
```

### 2. Atau jalankan SQL berikut di phpMyAdmin:
```sql
-- Tabel categories
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_category_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert kategori default
INSERT INTO `categories` (`name`) VALUES
('Novel'), ('Self-Help'), ('Teknologi'), ('Sejarah'), 
('Bisnis'), ('Fiksi'), ('Sains'), ('Pendidikan');

-- Tambah kolom description ke orders
ALTER TABLE `orders` 
ADD COLUMN `description` TEXT DEFAULT NULL 
COMMENT 'Deskripsi/status pesanan dari penjual' 
AFTER `date`;

-- Tabel seller_ratings
CREATE TABLE IF NOT EXISTS `seller_ratings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `seller_id` INT UNSIGNED NOT NULL COMMENT 'ID seller yang diberi rating',
  `buyer_id` INT UNSIGNED NOT NULL COMMENT 'ID buyer yang memberi rating',
  `order_id` INT UNSIGNED DEFAULT NULL COMMENT 'ID pesanan terkait',
  `rating` TINYINT UNSIGNED NOT NULL COMMENT 'Rating 1-5',
  `comment` TEXT DEFAULT NULL COMMENT 'Komentar review',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_seller_id` (`seller_id`),
  KEY `idx_buyer_id` (`buyer_id`),
  UNIQUE KEY `uq_buyer_seller_order` (`buyer_id`, `seller_id`, `order_id`),
  CONSTRAINT `fk_ratings_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ratings_buyer` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel user_profiles
CREATE TABLE IF NOT EXISTS `user_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL UNIQUE,
  `phone` VARCHAR(20) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `city` VARCHAR(100) DEFAULT NULL,
  `province` VARCHAR(100) DEFAULT NULL,
  `postal_code` VARCHAR(10) DEFAULT NULL,
  `date_of_birth` DATE DEFAULT NULL,
  `gender` ENUM('male','female','other') DEFAULT NULL,
  `social_media` JSON DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### 3. Login Demo Accounts
| Role | Email | Password |
|------|-------|----------|
| Admin | admin@ebookstore.com | admin123 |
| Seller | seller@ebookstore.com | seller123 |
| Buyer | buyer@ebookstore.com | buyer123 |

## Struktur File

```
ebookstore/
├── api/
│   ├── books.php          # API books
│   ├── categories.php      # API categories
│   ├── orders.php         # API orders
│   └── users.php          # API users
├── assets/
│   ├── css/               # Styles
│   └── js/                # Scripts
├── database/
│   ├── config.php         # Database configuration
│   └── ebookstore.sql     # Schema & seed data
├── includes/
│   ├── data.php           # Data loading
│   ├── footer.php         # Footer partial
│   ├── functions.php      # Helper functions
│   └── navbar.php         # Navigation
├── pages/
│   ├── admin_dashboard.php     # Admin dashboard (AJAX)
│   ├── book_detail.php         # Book detail (AJAX add cart)
│   ├── buyer_dashboard.php      # Buyer dashboard (AJAX)
│   ├── cart.php                # Shopping cart (AJAX)
│   ├── catalog.php             # Book catalog (AJAX)
│   ├── login.php              # Login
│   ├── logout.php             # Logout
│   ├── register.php           # Registration
│   └── seller_dashboard.php   # Seller dashboard (AJAX)
├── index.php              # Homepage
└── package.json          # Dependencies
```

## Teknologi

- **Backend**: PHP 7.4+ with MySQLi
- **Database**: MySQL 5.7+ / MariaDB 10.3+
- **Frontend**: HTML5, Tailwind CSS, Vanilla JavaScript
- **AJAX**: Fetch API
- **Fonts**: Google Fonts (Playfair Display, DM Sans)

## Changelog

### v3.0.0
- **Fitur Rating Seller**: Buyer dapat memberi rating 1-5 bintang + komentar
- **Halaman Profil**: Pengaturan profil untuk semua user (User, Seller, Admin)
- **Tabel seller_ratings**: Menyimpan rating dan review dari buyer
- **Tabel user_profiles**: Profil lengkap dengan alamat, kontak, media sosial
- **Dashboard Review**: Seller dapat melihat siapa yang memberi rating
- **Integrasi Navbar**: Link ke pengaturan profil

### v2.0.0
- Implementasi AJAX untuk semua fitur utama
- Fitur search & filter pesanan seller
- Update status pesanan dengan deskripsi
- Kategori baru untuk seller
- Database refactoring

### v1.0.0
- Release awal dengan data array (dummy)
- Basic CRUD operations
