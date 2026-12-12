-- Fix cancel per-attendee: registrasi TIDAK boleh jadi status=2 jika masih ada attendee aktif.
-- Gejala: cancel 1 orang di grup 3 → sisa kursi naik 3 (33→36) karena SEMUA attendee gugur
-- dari hitungan (r.status <> 2). Juga lepas kursi attendee cancelled yang masih menempel.
-- Jalankan di prod SEBELUM / SESUDAH deploy Registration_Model.php.

SET NAMES utf8mb4;

-- 1) Lepas kursi attendee yang sudah cancelled (jika masih memegang seat)
UPDATE act_seating_seat s
JOIN act_xmas_attendee a ON a.attendeeid = s.attendeeid
SET s.attendeeid = NULL, s.registrationid = NULL, s.assigned_by = NULL, s.assigned_date = NULL
WHERE a.status = 2;

-- 2) Registrasi status=2 tapi masih ada attendee aktif → kembalikan status:
--    ada confirmed → 1; selainnya → 0 (pending)
UPDATE act_xmas_registration r
JOIN (
    SELECT registrationid,
           SUM(status = 1) AS confirmed,
           SUM(status <> 2) AS active
    FROM act_xmas_attendee
    GROUP BY registrationid
) a ON a.registrationid = r.registrationid
SET r.status = IF(a.confirmed > 0, 1, 0)
WHERE r.status = 2
  AND a.active > 0;
