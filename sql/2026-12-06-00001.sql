-- Menu: Scan Check-in (Christmas) — activities/scan
-- Untuk PIC/Usher di hari H: scan QR / input kode, tampilkan nama + kursi.

INSERT INTO `set_menu` (`set_menuid`, `parent_set_menuid`, `name`, `path`, `icon`, `order`, `suspended`)
VALUES (136, 132, 'Scan Check-in', 'activities/scan', 'fas fa-qrcode', 97, 0);

-- Hak akses disamakan dengan menu Registration (set_menuid = 120)
INSERT INTO `set_menu_admin` (`set_menuid`, `mst_adminid`, `view`, `new`, `update`, `delete`, `print`, `export`)
SELECT 136, `mst_adminid`, `view`, `new`, `update`, `delete`, `print`, `export`
FROM `set_menu_admin`
WHERE `set_menuid` = 120;
