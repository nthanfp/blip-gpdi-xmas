-- Booking #1005 Usindah Kopo Permai → 47 booking PRIVATE (1 booking = 1 nama, 1 seat = 1 nama)
-- Tanpa gelar Bu/Bpk/Pa/Ibu — langsung nama. Phone kosong.
-- Urutan seat dipertahankan: seat_number → urut FIELD nama di bawah.
-- SEKALI JALAN di prod (state awal: 1005 private 'Usindah Kopo Permai', 47 seat, 0 response).
SET NAMES utf8mb4;

-- 1) Hapus response publik lama (jika ada)
DELETE FROM act_xmas_booking_response WHERE bookingid = 1005;

-- 2) Booking 1005 → private, orang pertama (Tjunlan), 1 seat
UPDATE act_xmas_booking
SET type = 'private', seats = 1, max_responses = NULL,
    name = 'Tjunlan', phone = NULL,
    confirmed_count = NULL, confirmed_date = NULL,
    modified_date = NOW()
WHERE bookingid = 1005;

-- 3) Booking baru orang ke-2 s/d ke-47 (private, 1 seat)
INSERT INTO act_xmas_booking (floor, seats, name, phone, keterangan, tag, status, type, created_date) VALUES
(1, 1, 'Anita', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Eeng', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Yuli', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Sena', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Ci Soka', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Ester', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Tekhian', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Didi', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Eli', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Ci Ling²', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Tjiu Lan', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Nio', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Elia', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Sutanto', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Agustin', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Martha Pesik', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Linda', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Robert', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Euis', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Munthe', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Elien', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Ellis', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Heria', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Ivan', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Susi', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Evi Yanti', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Yanik V', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Buncen', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Tioni', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Saurna Aritonang', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Maria', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Henny', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Fenni', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Dwibayanti', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Fenny', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Jaya', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Lily', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Anie', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Robert Liman', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Merry K', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Rosita', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Dessy', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Dewi Andreani', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Louis', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Bacheny', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW()),
(1, 1, 'Leni Tarigan', NULL, 'GPDI KOPO PERMAI', 'USINDAH', 0, 'private', NOW());

-- 4) Petakan 47 kursi fisik (urut seat_number) → 47 booking (urut FIELD nama)
CREATE TEMPORARY TABLE tmp_person (rn INT PRIMARY KEY, bookingid BIGINT);
INSERT INTO tmp_person (rn, bookingid)
SELECT ROW_NUMBER() OVER (ORDER BY FIELD(name, 'Tjunlan','Anita','Eeng','Yuli','Sena','Ci Soka','Ester','Tekhian','Didi','Eli','Ci Ling²','Tjiu Lan','Nio','Elia','Sutanto','Agustin','Martha Pesik','Linda','Robert','Euis','Munthe','Elien','Ellis','Heria','Ivan','Susi','Evi Yanti','Yanik V','Buncen','Tioni','Saurna Aritonang','Maria','Henny','Fenni','Dwibayanti','Fenny','Jaya','Lily','Anie','Robert Liman','Merry K','Rosita','Dessy','Dewi Andreani','Louis','Bacheny','Leni Tarigan')), bookingid
FROM act_xmas_booking
WHERE floor = 1 AND seats = 1 AND name IN ('Tjunlan','Anita','Eeng','Yuli','Sena','Ci Soka','Ester','Tekhian','Didi','Eli','Ci Ling²','Tjiu Lan','Nio','Elia','Sutanto','Agustin','Martha Pesik','Linda','Robert','Euis','Munthe','Elien','Ellis','Heria','Ivan','Susi','Evi Yanti','Yanik V','Buncen','Tioni','Saurna Aritonang','Maria','Henny','Fenni','Dwibayanti','Fenny','Jaya','Lily','Anie','Robert Liman','Merry K','Rosita','Dessy','Dewi Andreani','Louis','Bacheny','Leni Tarigan');

CREATE TEMPORARY TABLE tmp_seat (rn INT PRIMARY KEY, seat_id BIGINT);
INSERT INTO tmp_seat (rn, seat_id)
SELECT ROW_NUMBER() OVER (ORDER BY s.seat_number), s.id
FROM act_seating_seat s
WHERE s.floor_id = 1 AND s.bookingid = 1005;

UPDATE act_seating_seat s
JOIN tmp_seat ts ON ts.seat_id = s.id
JOIN tmp_person tp ON tp.rn = ts.rn
SET s.bookingid = tp.bookingid;

DROP TEMPORARY TABLE tmp_person;
DROP TEMPORARY TABLE tmp_seat;
