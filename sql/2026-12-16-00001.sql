/* WA Send: jenis pesan "Informasi Pindah Lantai" — task diambil dari log
   act_log_admin deskripsi "Change floor of registration {REF} to Floor {N}"
   (sumber: Registration::data_change_floor). Idempotent — aman dijalankan ulang. */

ALTER TABLE set_wa_msgtype
    MODIFY scope ENUM('registration','booking','moved') NOT NULL DEFAULT 'registration';

INSERT INTO set_wa_msgtype (code, name, template, scope, suspended)
SELECT 'floor_change_confirm', 'Informasi Pindah Lantai',
       'Halo Bpk/Ibu,\n\nKami dari Panitia Natal GPdI Kopo Permai memberitahukan bahwa demi kemudahan penempatan, Bapak/Ibu telah dipindahkan ke lantai berikut:\n\n{LIST}\n\nInformasi nomor kursi akan kami kirimkan menyusul.\n\nAtas perhatian Bapak/Ibu, kami ucapkan terima kasih.\nTuhan Yesus Memberkati',
       'moved', 0
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM set_wa_msgtype WHERE code = 'floor_change_confirm');

UPDATE set_wa_msgtype
SET name    = 'Informasi Pindah Lantai',
    template = 'Halo Bpk/Ibu,\n\nKami dari Panitia Natal GPdI Kopo Permai memberitahukan bahwa demi kemudahan penempatan, Bapak/Ibu telah dipindahkan ke lantai berikut:\n\n{LIST}\n\nInformasi nomor kursi akan kami kirimkan menyusul.\n\nAtas perhatian Bapak/Ibu, kami ucapkan terima kasih.\nTuhan Yesus Memberkati'
WHERE code = 'floor_change_confirm';
