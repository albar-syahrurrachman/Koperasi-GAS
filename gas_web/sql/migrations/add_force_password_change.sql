ALTER TABLE `pengguna`
    ADD COLUMN `force_password_change` TINYINT(1) NOT NULL DEFAULT 0;
