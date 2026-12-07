-- Floor 1 seating: match image layout (313 seats, 18 rows) — keep snake numbering
-- Structure (visual LTR, snake only reverses numbers):
--   r1-5   5|5|4|5 (19)          r6,11  indent + 4|5|5|4 (18)
--   r7-10  5|5|5|5 (20)          r12-14 4|5|5|5 (19)
--   r15    indent + 3|3 P 1|5|3 (15)   r16 indent + 3|3 P 2|3 P 2|2 (15)
--   r17    indent + 3 + sound(4) + 2 (5)   r18 indent + 3 + sound(4) + 7 (10) force_forward
-- Divider "Back Area" before r14 (after seat 249). norm_units=20, norm_aisles=3.
-- Rollback: sql/2026-12-07-00002-rollback.sql

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 0) Clear occupied seats floor 1 (safety; sudah 0 saat migrasi)
UPDATE act_seating_seat
SET attendeeid = NULL, registrationid = NULL, bookingid = NULL,
    assigned_by = NULL, assigned_date = NULL
WHERE floor_id = 1 AND (attendeeid IS NOT NULL OR bookingid IS NOT NULL);

-- 1) force_forward: snake parity exceptions (row 18 gambar = forward)
ALTER TABLE act_seating_row
  ADD COLUMN force_forward TINYINT(1) NOT NULL DEFAULT 0 AFTER no_aisle;

-- 2) Floor norms + caption
UPDATE act_seating_floor
SET norm_units = 20,
    norm_aisles = 3,
    caption = '4 blocks · rows 6/11 indent left · back area after 249 (pillars + sound system) — 313 seats'
WHERE id = 1;

-- 3) Keep rows 1–18, drop old 19–21; reset labels / no_aisle / divider
DELETE FROM act_seating_row WHERE floor_id = 1 AND sort_order >= 19;
UPDATE act_seating_row
SET label = NULL,
    no_aisle = 0,
    divider_caption = NULL,
    force_forward = 0
WHERE floor_id = 1;
UPDATE act_seating_row
SET divider_caption = 'Back Area'
WHERE floor_id = 1 AND sort_order = 14;
UPDATE act_seating_row
SET force_forward = 1
WHERE floor_id = 1 AND sort_order = 18;

-- 4) Rebuild slots rows 1–18
DELETE FROM act_seating_slot
WHERE row_id IN (SELECT id FROM (SELECT id FROM act_seating_row WHERE floor_id = 1) t);

INSERT INTO act_seating_slot (row_id, sort_order, type, seat_count, units) VALUES
-- r1-5: 5 + 5 + 4 + 5 = 19 (pad auto → 20)
(1,1,'seat',5,5),  (1,2,'aisle',0,0), (1,3,'seat',5,5),  (1,4,'aisle',0,0), (1,5,'seat',4,4),  (1,6,'aisle',0,0), (1,7,'seat',5,5),
(2,1,'seat',5,5),  (2,2,'aisle',0,0), (2,3,'seat',5,5),  (2,4,'aisle',0,0), (2,5,'seat',4,4),  (2,6,'aisle',0,0), (2,7,'seat',5,5),
(3,1,'seat',5,5),  (3,2,'aisle',0,0), (3,3,'seat',5,5),  (3,4,'aisle',0,0), (3,5,'seat',4,4),  (3,6,'aisle',0,0), (3,7,'seat',5,5),
(4,1,'seat',5,5),  (4,2,'aisle',0,0), (4,3,'seat',5,5),  (4,4,'aisle',0,0), (4,5,'seat',4,4),  (4,6,'aisle',0,0), (4,7,'seat',5,5),
(5,1,'seat',5,5),  (5,2,'aisle',0,0), (5,3,'seat',5,5),  (5,4,'aisle',0,0), (5,5,'seat',4,4),  (5,6,'aisle',0,0), (5,7,'seat',5,5),
-- r6: indent + 4 + 5 + 5 + 4 = 18
(6,1,'hidden',0,1),(6,2,'seat',4,4),  (6,3,'aisle',0,0), (6,4,'seat',5,5),  (6,5,'aisle',0,0), (6,6,'seat',5,5),  (6,7,'aisle',0,0), (6,8,'seat',4,4),
-- r7-10: 5 + 5 + 5 + 5 = 20
(7,1,'seat',5,5),  (7,2,'aisle',0,0), (7,3,'seat',5,5),  (7,4,'aisle',0,0), (7,5,'seat',5,5),  (7,6,'aisle',0,0), (7,7,'seat',5,5),
(8,1,'seat',5,5),  (8,2,'aisle',0,0), (8,3,'seat',5,5),  (8,4,'aisle',0,0), (8,5,'seat',5,5),  (8,6,'aisle',0,0), (8,7,'seat',5,5),
(9,1,'seat',5,5),  (9,2,'aisle',0,0), (9,3,'seat',5,5),  (9,4,'aisle',0,0), (9,5,'seat',5,5),  (9,6,'aisle',0,0), (9,7,'seat',5,5),
(10,1,'seat',5,5), (10,2,'aisle',0,0),(10,3,'seat',5,5), (10,4,'aisle',0,0),(10,5,'seat',5,5), (10,6,'aisle',0,0),(10,7,'seat',5,5),
-- r11: indent + 4 + 5 + 5 + 4 = 18
(11,1,'hidden',0,1),(11,2,'seat',4,4),(11,3,'aisle',0,0),(11,4,'seat',5,5),(11,5,'aisle',0,0),(11,6,'seat',5,5),(11,7,'aisle',0,0),(11,8,'seat',4,4),
-- r12-14: 4 + 5 + 5 + 5 = 19
(12,1,'seat',4,4), (12,2,'aisle',0,0),(12,3,'seat',5,5), (12,4,'aisle',0,0),(12,5,'seat',5,5), (12,6,'aisle',0,0),(12,7,'seat',5,5),
(13,1,'seat',4,4), (13,2,'aisle',0,0),(13,3,'seat',5,5), (13,4,'aisle',0,0),(13,5,'seat',5,5), (13,6,'aisle',0,0),(13,7,'seat',5,5),
(14,1,'seat',4,4), (14,2,'aisle',0,0),(14,3,'seat',5,5), (14,4,'aisle',0,0),(14,5,'seat',5,5), (14,6,'aisle',0,0),(14,7,'seat',5,5),
-- r15: indent + 3 | 3 P 1 | 5 | 3 = 15 seats, 17 units
(15,1,'hidden',0,1),(15,2,'seat',3,3),(15,3,'aisle',0,0),(15,4,'seat',3,3),(15,5,'pillar',0,1),(15,6,'seat',1,1),(15,7,'aisle',0,0),(15,8,'seat',5,5),(15,9,'aisle',0,0),(15,10,'seat',3,3),
-- r16: indent + 3 | 3 P 2 | 3 P 2 | 2 = 15 seats, 18 units
(16,1,'hidden',0,1),(16,2,'seat',3,3),(16,3,'aisle',0,0),(16,4,'seat',3,3),(16,5,'pillar',0,1),(16,6,'seat',2,2),(16,7,'aisle',0,0),(16,8,'seat',3,3),(16,9,'pillar',0,1),(16,10,'seat',2,2),(16,11,'aisle',0,0),(16,12,'seat',2,2),
-- r17: indent + 3 + sound(4) + 2 = 5 seats, 10 units (pad → 20)
(17,1,'hidden',0,1),(17,2,'seat',3,3),(17,3,'aisle',0,0),(17,4,'empty',0,4),(17,5,'aisle',0,0),(17,6,'seat',2,2),(17,7,'aisle',0,0),
-- r18: indent + 3 + sound(4) + 7 = 10 seats, 15 units (pad → 20) force_forward
(18,1,'hidden',0,1),(18,2,'seat',3,3),(18,3,'aisle',0,0),(18,4,'empty',0,4),(18,5,'aisle',0,0),(18,6,'seat',7,7),(18,7,'aisle',0,0);

-- 5) Rebuild seats floor 1 → 313 (row map by seat range)
DELETE FROM act_seating_seat WHERE floor_id = 1;

INSERT INTO act_seating_seat (floor_id, row_id, seat_number)
SELECT 1,
  CASE
    WHEN n <= 19  THEN 1
    WHEN n <= 38  THEN 2
    WHEN n <= 57  THEN 3
    WHEN n <= 76  THEN 4
    WHEN n <= 95  THEN 5
    WHEN n <= 113 THEN 6
    WHEN n <= 133 THEN 7
    WHEN n <= 153 THEN 8
    WHEN n <= 173 THEN 9
    WHEN n <= 193 THEN 10
    WHEN n <= 211 THEN 11
    WHEN n <= 230 THEN 12
    WHEN n <= 249 THEN 13
    WHEN n <= 268 THEN 14
    WHEN n <= 283 THEN 15
    WHEN n <= 298 THEN 16
    WHEN n <= 303 THEN 17
    ELSE 18
  END AS row_id,
  n
FROM (
  SELECT @r := @r + 1 AS n
  FROM information_schema.columns a
  CROSS JOIN information_schema.columns b
  CROSS JOIN (SELECT @r := 0) init
  LIMIT 313
) seq;

-- 6) Capacity floor 1: 312 → 313
UPDATE set_xmas_floor SET capacity = 313 WHERE floor = 1;

SET FOREIGN_KEY_CHECKS = 1;
