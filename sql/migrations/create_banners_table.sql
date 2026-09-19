-- Migration: Create banners table for promo slider feature
-- Created: 2026-05-12

CREATE TABLE banners (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL COMMENT 'judul banner',
    description TEXT COMMENT 'deskripsi promo',
    image_path VARCHAR(500) COMMENT 'path gambar yang diupload',
    is_active TINYINT(1) DEFAULT 1 COMMENT 'aktif/nonaktif',
    sort_order INT DEFAULT 0 COMMENT 'urutan tampil',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabel untuk banner/promo slider koperasi';