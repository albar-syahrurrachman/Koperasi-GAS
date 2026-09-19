CREATE TABLE promos (
  id INT PRIMARY KEY AUTO_INCREMENT,
  title VARCHAR(255) NOT NULL COMMENT 'judul promo',
  description TEXT COMMENT 'deskripsi singkat promo',
  image_path VARCHAR(500) COMMENT 'path gambar promo',
  badge VARCHAR(50) COMMENT 'badge label: Baru, Hot, Terbatas, dll',
  badge_color VARCHAR(20) DEFAULT 'orange' COMMENT 'warna badge: orange, red, green, blue',
  start_date DATE COMMENT 'tanggal mulai promo',
  end_date DATE COMMENT 'tanggal berakhir promo',
  is_active TINYINT(1) DEFAULT 1 COMMENT 'aktif/nonaktif',
  sort_order INT DEFAULT 0 COMMENT 'urutan tampil',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabel promo/deals koperasi';
