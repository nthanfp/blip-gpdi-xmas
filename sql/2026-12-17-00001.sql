-- Tambah kolom checkin_date (kapan attendee di-check-in via Scan).
-- Data saja — belum ditampilkan di UI mana pun. Idempotent.
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'act_xmas_attendee' AND COLUMN_NAME = 'checkin_date');
SET @sql := IF(@col = 0,
    'ALTER TABLE act_xmas_attendee ADD COLUMN checkin_date DATETIME NULL AFTER status',
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
