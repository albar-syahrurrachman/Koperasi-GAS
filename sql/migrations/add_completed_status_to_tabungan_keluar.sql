-- Migration: Add 'completed' status and missing columns to tabungan_keluar
-- Run this once to support the full withdrawal lifecycle

-- 1) Expand the status enum to include 'completed'
ALTER TABLE tabungan_keluar
  MODIFY COLUMN `status` ENUM('pending','approved','rejected','completed') NOT NULL DEFAULT 'pending';

-- 2) Add completed_at column (used by mark_completed action)
ALTER TABLE tabungan_keluar
  ADD COLUMN `completed_at` TIMESTAMP NULL DEFAULT NULL AFTER `admin_notes`;

-- 3) Add approved_at column (set when admin approves)
ALTER TABLE tabungan_keluar
  ADD COLUMN `approved_at` TIMESTAMP NULL DEFAULT NULL AFTER `admin_notes`;
