-- WA: scope template (registration/booking) + template undangan booking tag TAMU GPDI
-- jalankan di server setelah SQL sebelumnya

SET NAMES utf8mb4;

-- 1) Kolom scope + tag pada master jenis pesan
ALTER TABLE set_wa_msgtype
    ADD COLUMN scope ENUM('registration','booking') NOT NULL DEFAULT 'registration' AFTER template,
    ADD COLUMN tag VARCHAR(50) NULL AFTER scope;

-- 2) Seed: Undangan Tamu GPDI (scope booking, target tag "TAMU GPDI")
--    Placeholder: {NAME} = nama booking, {LINK} = URL undangan /invitation/{id}/{slug}
INSERT INTO set_wa_msgtype (code, name, template, scope, tag, suspended)
SELECT 'booking_tamu_gpdi', 'Undangan Tamu GPDI',
       'Selamat pagi Bapak/Ibu {NAME} 🙏🏻\n\nKami dari tim Humas Natal GPdI Kopo Permai izin mau mengirimkan Undangan Natal yang dikirimkan oleh Tante Ruth ☺️🙏🏻\n\n{LINK}\n\nMohon kesediaannya untuk Bapak/Ibu mengisi undangan yang sudah dikirimkan.\n\nSekian informasi yang dapat kami sampaikan.\nTerima kasih, Tuhan Yesus memberkati 😇🙏🏻',
       'booking', 'TAMU GPDI', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM set_wa_msgtype WHERE code = 'booking_tamu_gpdi');
