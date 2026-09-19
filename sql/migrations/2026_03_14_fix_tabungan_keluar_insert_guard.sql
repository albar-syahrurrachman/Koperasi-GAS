-- Fix: harmonize tabungan_keluar guard trigger with current withdrawal model.
-- Reason:
-- 1) Avoid double-counting approved withdrawals.
-- 2) Keep compatibility with installations where tabungan_masuk has no `status` column.
--
-- Effective rule:
-- - Allow withdrawal when requested amount <= current sum(tabungan_masuk.jumlah)
--   for the same user and jenis.

DROP TRIGGER IF EXISTS cek_saldo_sebelum_cair;
DROP TRIGGER IF EXISTS trg_tabungan_keluar_before_insert_guard;

DELIMITER $$
CREATE TRIGGER trg_tabungan_keluar_before_insert_guard
BEFORE INSERT ON tabungan_keluar
FOR EACH ROW
BEGIN
  DECLARE total_masuk DECIMAL(20,2) DEFAULT 0;

  IF NEW.jumlah IS NULL OR NEW.jumlah <= 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Jumlah penarikan harus lebih dari 0';
  END IF;

  SELECT COALESCE(SUM(jumlah), 0)
    INTO total_masuk
  FROM tabungan_masuk
  WHERE id_pengguna = NEW.id_pengguna
    AND id_jenis_tabungan = NEW.id_jenis_tabungan;

  IF NEW.jumlah > total_masuk THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Saldo tabungan tidak mencukupi';
  END IF;
END$$
DELIMITER ;
