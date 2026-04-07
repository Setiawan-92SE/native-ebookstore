-- ============================================================
--  EbookStore — Database Schema & Seed Data
--  Compatible with: MySQL 5.7+ / MariaDB 10.3+
--  Import via: phpMyAdmin > Import > pilih file ini
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";
SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- Buat & pilih database
-- ------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `ebookstore`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `ebookstore`;

-- ============================================================
-- TABEL: users
-- ============================================================
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100)    NOT NULL,
  `email`      VARCHAR(150)    NOT NULL,
  `password`   VARCHAR(255)    NOT NULL COMMENT 'Ganti dengan password_hash() di produksi',
  `role`       ENUM('admin','seller','buyer') NOT NULL DEFAULT 'buyer',
  `avatar`     VARCHAR(10)     NOT NULL DEFAULT 'U',
  `store_name` VARCHAR(150)    DEFAULT NULL COMMENT 'Khusus role seller',
  `bio`        TEXT            DEFAULT NULL COMMENT 'Khusus role seller',
  `joined`     DATE            NOT NULL,
  `created_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `avatar`, `store_name`, `bio`, `joined`) VALUES
(1, 'Admin Utama',   'admin@ebookstore.com',   'admin123',  'admin',  'A', NULL,                   NULL,                                                      '2023-01-01'),
(2, 'Budi Santoso',  'seller@ebookstore.com',  'seller123', 'seller', 'B', 'Budi Books Store',     'Penjual buku profesional dengan koleksi terlengkap.',     '2023-03-15'),
(3, 'Siti Rahayu',   'buyer@ebookstore.com',   'buyer123',  'buyer',  'S', NULL,                   NULL,                                                      '2023-06-20'),
(4, 'Rina Penerbit', 'seller2@ebookstore.com', 'seller123', 'seller', 'R', 'Rina Digital Books',   'Spesialis buku teknologi dan bisnis.',                    '2023-04-10');

-- ============================================================
-- TABEL: books
-- ============================================================
DROP TABLE IF EXISTS `books`;
CREATE TABLE `books` (
  `id`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `title`       VARCHAR(200)    NOT NULL,
  `author`      VARCHAR(150)    NOT NULL,
  `category`    VARCHAR(80)     NOT NULL,
  `price`       INT UNSIGNED    NOT NULL COMMENT 'Harga dalam Rupiah',
  `cover_color` VARCHAR(200)    NOT NULL COMMENT 'CSS gradient untuk cover buku',
  `rating`      DECIMAL(3,1)    NOT NULL DEFAULT 0.0,
  `sold`        INT UNSIGNED    NOT NULL DEFAULT 0,
  `is_new`      TINYINT(1)      NOT NULL DEFAULT 0,
  `seller_id`   INT UNSIGNED    NOT NULL,
  `description` TEXT            DEFAULT NULL,
  `pages`       SMALLINT UNSIGNED DEFAULT NULL,
  `language`    VARCHAR(50)     DEFAULT 'Indonesia',
  `publisher`   VARCHAR(100)    DEFAULT NULL,
  `year`        YEAR            DEFAULT NULL,
  `stock`       INT UNSIGNED    NOT NULL DEFAULT 0,
  `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_category`  (`category`),
  KEY `idx_seller_id` (`seller_id`),
  CONSTRAINT `fk_books_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `books` (`id`, `title`, `author`, `category`, `price`, `cover_color`, `rating`, `sold`, `is_new`, `seller_id`, `description`, `pages`, `language`, `publisher`, `year`, `stock`) VALUES
(1,  'Laskar Pelangi',            'Andrea Hirata',       'Novel',     75000,  'linear-gradient(135deg, #1e3a5f, #2d6a9f)', 4.9, 1240, 0, 2, 'Novel inspiratif tentang semangat anak-anak Belitung mengejar mimpi meski penuh keterbatasan.',                                529, 'Indonesia', 'Bentang Pustaka', 2005, 50),
(2,  'Atomic Habits',             'James Clear',         'Self-Help', 129000, 'linear-gradient(135deg, #1a1a2e, #e94560)', 4.8,  980, 0, 2, 'Panduan membangun kebiasaan baik dan menghancurkan kebiasaan buruk secara ilmiah.',                                      320, 'Indonesia', 'Gramedia',        2020, 80),
(3,  'Clean Code',                'Robert C. Martin',    'Teknologi', 159000, 'linear-gradient(135deg, #0d1117, #238636)', 4.7,  750, 0, 4, 'Panduan menulis kode yang bersih, terstruktur, dan mudah dipahami oleh tim developer.',                                   431, 'Indonesia', 'Informatika',     2019, 30),
(4,  'Sapiens',                   'Yuval Noah Harari',   'Sejarah',   149000, 'linear-gradient(135deg, #2d1b00, #c8860a)', 4.8,  890, 0, 4, 'Sejarah singkat umat manusia dari zaman purba hingga era modern yang mengubah cara pandang kita.',                        512, 'Indonesia', 'Gramedia',        2017, 45),
(5,  'The Psychology of Money',   'Morgan Housel',       'Bisnis',    119000, 'linear-gradient(135deg, #064e3b, #10b981)', 4.7,  670, 1, 2, 'Memahami perilaku unik manusia terhadap uang dan cara membuat keputusan keuangan yang lebih baik.',                       256, 'Indonesia', 'Gramedia',        2022, 60),
(6,  'Dune',                      'Frank Herbert',       'Fiksi',     135000, 'linear-gradient(135deg, #451a03, #d97706)', 4.9,  550, 0, 4, 'Epos sains fiksi epik tentang dinasti, ekologi, dan agama di planet padang pasir Arrakis.',                               687, 'Indonesia', 'Gramedia',        2021, 35),
(7,  'Python Crash Course',       'Eric Matthes',        'Teknologi', 189000, 'linear-gradient(135deg, #1e3a5f, #3b82f6)', 4.6,  820, 1, 4, 'Panduan lengkap belajar Python untuk pemula dengan proyek-proyek praktis yang menarik.',                                  544, 'Indonesia', 'Informatika',     2023, 70),
(8,  'Rich Dad Poor Dad',         'Robert Kiyosaki',     'Bisnis',     95000, 'linear-gradient(135deg, #7c2d12, #ef4444)', 4.6, 1100, 0, 2, 'Pelajaran keuangan dari dua ayah dengan pola pikir berbeda tentang uang dan investasi.',                                   336, 'Indonesia', 'Gramedia',        2015, 90),
(9,  'A Brief History of Time',   'Stephen Hawking',     'Sains',     110000, 'linear-gradient(135deg, #1e1b4b, #7c3aed)', 4.7,  430, 0, 4, 'Perjalanan luar biasa dari big bang hingga lubang hitam, ditulis oleh fisikawan terbesar abad ini.',                      212, 'Indonesia', 'Gramedia',        2018, 25),
(10, 'Filosofi Teras',            'Henry Manampiring',   'Self-Help',  85000, 'linear-gradient(135deg, #14532d, #84cc16)', 4.8,  960, 0, 2, 'Filsafat Stoa ala Marcus Aurelius yang diaplikasikan untuk menghadapi kekhawatiran kehidupan modern.',                    296, 'Indonesia', 'Kompas',          2019, 55),
(11, 'Bumi',                      'Tere Liye',           'Novel',      79000, 'linear-gradient(135deg, #0c4a6e, #06b6d4)', 4.7, 1080, 0, 2, 'Petualangan Raib si gadis ajaib yang bisa menghilang, membawa pembaca ke dunia paralel yang menakjubkan.',                 440, 'Indonesia', 'Gramedia',        2014, 65),
(12, 'Zero to One',               'Peter Thiel',         'Bisnis',    125000, 'linear-gradient(135deg, #18181b, #71717a)', 4.6,  480, 1, 4, 'Catatan tentang startup dan cara membangun masa depan dengan menciptakan sesuatu yang benar-benar baru.',                 224, 'Indonesia', 'Gramedia',        2022, 40);

-- ============================================================
-- TABEL: orders
-- ============================================================
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id`         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `buyer_id`   INT UNSIGNED    NOT NULL,
  `book_id`    INT UNSIGNED    NOT NULL,
  `quantity`   SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `total`      INT UNSIGNED    NOT NULL COMMENT 'Total harga dalam Rupiah',
  `status`     ENUM('pending','processing','completed','cancelled') NOT NULL DEFAULT 'pending',
  `date`       DATE            NOT NULL,
  `description` TEXT           DEFAULT NULL COMMENT 'Deskripsi/status pesanan dari penjual',
  `created_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_buyer_id` (`buyer_id`),
  KEY `idx_book_id`  (`book_id`),
  KEY `idx_status`   (`status`),
  CONSTRAINT `fk_orders_buyer` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_orders_book`  FOREIGN KEY (`book_id`)  REFERENCES `books` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `orders` (`id`, `buyer_id`, `book_id`, `quantity`, `total`, `status`, `date`) VALUES
(1, 3, 1,  1,  75000, 'completed',  '2024-01-15'),
(2, 3, 2,  1, 129000, 'completed',  '2024-01-20'),
(3, 3, 5,  1, 119000, 'processing', '2024-02-01'),
(4, 3, 10, 1,  85000, 'completed',  '2024-02-10');

-- ============================================================
-- TABEL: cart (opsional — alternatif session-based cart)
-- ============================================================
DROP TABLE IF EXISTS `cart`;
CREATE TABLE `cart` (
  `id`         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED    NOT NULL,
  `book_id`    INT UNSIGNED    NOT NULL,
  `qty`        SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `added_at`   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_book` (`user_id`, `book_id`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_book` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABEL: categories
-- ============================================================
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id`         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(80)      NOT NULL,
  `created_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_category_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`name`) VALUES
('Novel'), ('Self-Help'), ('Teknologi'), ('Sejarah'), ('Bisnis'), ('Fiksi'), ('Sains'), ('Pendidikan');

-- ============================================================
-- TABEL: seller_ratings
-- ============================================================
DROP TABLE IF EXISTS `seller_ratings`;
CREATE TABLE `seller_ratings` (
  `id`         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `seller_id`  INT UNSIGNED    NOT NULL COMMENT 'ID seller yang diberi rating',
  `buyer_id`   INT UNSIGNED    NOT NULL COMMENT 'ID buyer yang memberi rating',
  `order_id`   INT UNSIGNED    DEFAULT NULL COMMENT 'ID pesanan terkait (nullable)',
  `rating`     TINYINT UNSIGNED NOT NULL COMMENT 'Rating 1-5',
  `comment`    TEXT            DEFAULT NULL COMMENT 'Komentar review',
  `created_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_seller_id` (`seller_id`),
  KEY `idx_buyer_id` (`buyer_id`),
  UNIQUE KEY `uq_buyer_seller_order` (`buyer_id`, `seller_id`, `order_id`),
  CONSTRAINT `fk_ratings_seller` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ratings_buyer`  FOREIGN KEY (`buyer_id`)  REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed data rating
INSERT INTO `seller_ratings` (`seller_id`, `buyer_id`, `order_id`, `rating`, `comment`) VALUES
(2, 3, 1, 5, 'Seller sangat responsif dan pengiriman cepat! Buku dalam kondisi baik.'),
(2, 3, 2, 4, 'Buku lengkap sesuai deskripsi, packaging bagus.'),
(4, 3, 4, 5, 'Pelayanan sangat memuaskan, recommended!');

-- ============================================================
-- TABEL: user_profiles (profil tambahan untuk users)
-- ============================================================
DROP TABLE IF EXISTS `user_profiles`;
CREATE TABLE `user_profiles` (
  `id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `user_id`      INT UNSIGNED    NOT NULL UNIQUE,
  `phone`        VARCHAR(20)     DEFAULT NULL,
  `address`      TEXT            DEFAULT NULL,
  `city`         VARCHAR(100)   DEFAULT NULL,
  `province`     VARCHAR(100)   DEFAULT NULL,
  `postal_code`  VARCHAR(10)    DEFAULT NULL,
  `date_of_birth` DATE          DEFAULT NULL,
  `gender`       ENUM('male','female','other') DEFAULT NULL,
  `social_media` JSON           DEFAULT NULL COMMENT '{"instagram": "", "twitter": "", "website": ""}',
  `created_at`   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed profile data
INSERT INTO `user_profiles` (`user_id`, `phone`, `address`, `city`, `province`, `postal_code`) VALUES
(1, '081234567890', 'Jl. Sudirman No. 1', 'Jakarta Selatan', 'DKI Jakarta', '12190'),
(2, '081234567891', 'Jl. Gatot Subroto No. 50', 'Bandung', 'Jawa Barat', '40191'),
(3, '081234567892', 'Jl. Ahmad Yani No. 25', 'Surabaya', 'Jawa Timur', '60231'),
(4, '081234567893', 'Jl. PDiponegoro No. 78', 'Yogyakarta', 'DI Yogyakarta', '55111');

-- ============================================================
-- Ringkasan data yang diimport
-- ============================================================
SELECT 'users'          AS tabel, COUNT(*) AS total FROM users
UNION ALL
SELECT 'books',          COUNT(*) FROM books
UNION ALL
SELECT 'orders',         COUNT(*) FROM orders
UNION ALL
SELECT 'categories',     COUNT(*) FROM categories
UNION ALL
SELECT 'seller_ratings', COUNT(*) FROM seller_ratings
UNION ALL
SELECT 'user_profiles', COUNT(*) FROM user_profiles;
