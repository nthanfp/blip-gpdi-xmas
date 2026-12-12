-- WA Master: jenis pesan + tracking done per kode undangan + menu halaman kirim WA manual
-- jalankan di server setelah SQL sebelumnya

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1) Master jenis pesan WA
CREATE TABLE IF NOT EXISTS set_wa_msgtype (
    msgtypeid SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(30) NOT NULL,
    name VARCHAR(100) NOT NULL,
    template TEXT NOT NULL,
    suspended TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (msgtypeid),
    UNIQUE KEY uq_wa_msgtype_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed: Konfirmasi Hadir (template pakai {LIST} untuk blok daftar)
INSERT INTO set_wa_msgtype (code, name, template, suspended)
SELECT 'confirm', 'Konfirmasi Hadir',
       'Halo Bpk/Ibu,\n\nKami dari Panitia Natal GPdI Kopo Permai menginformasikan bahwa acara Perayaan Natal akan dilaksanakan pada Minggu, 20 Desember 2026 pukul 17.00 WIB.\n\n{LIST}\n\nMohon konfirmasi kehadiran Bapak/Ibu diwajibkan dengan membalas: *HADIR* atau *TIDAK HADIR*.\n\nAtas perhatian dan konfirmasi Bapak/Ibu, kami ucapkan terima kasih.\nTuhan Yesus Memberkati',
       0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM set_wa_msgtype WHERE code = 'confirm');

-- 2) Tracking done per (jenis pesan + kode undangan)
CREATE TABLE IF NOT EXISTS act_wa_done (
    wadoneid BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    msgtypeid SMALLINT UNSIGNED NOT NULL,
    ref_code VARCHAR(10) NOT NULL,
    mst_adminid SMALLINT UNSIGNED NULL,
    done_date DATETIME NOT NULL,
    PRIMARY KEY (wadoneid),
    UNIQUE KEY uq_wa_done (msgtypeid, ref_code),
    KEY idx_wa_done_type (msgtypeid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Menu 137: WA Send (parent 132 Christmas)
INSERT INTO set_menu (set_menuid, parent_set_menuid, name, path, suspended, `order`, icon)
SELECT 137, 132, 'WA Send', 'activities/wa', 0, 98, 'fab fa-whatsapp'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM set_menu WHERE set_menuid = 137);

-- Grant: salin dari menu 136 (Scan) untuk admin yang punya akses
INSERT INTO set_menu_admin (set_menuid, mst_adminid, view, `new`, `update`, `delete`, print, export)
SELECT 137, mst_adminid, view, `new`, `update`, `delete`, print, export
FROM set_menu_admin
WHERE set_menuid = 136
  AND NOT EXISTS (SELECT 1 FROM set_menu_admin WHERE set_menuid = 137);

SET FOREIGN_KEY_CHECKS = 1;
