-- Floor 2 seating: match image layout (181 seats) — keep snake numbering
-- Structure: normal rows 5+aisle+10+aisle+5; row5 left=4 (hidden pad 1);
-- row9: 5 + seat165(aisle-width) + 10 + seat176(aisle-width) + 5 = 22, no_aisle
-- Aisle CSS = 1 flex unit (= 1 seat width) so columns align

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1) Floor norms + caption
UPDATE act_seating_floor
SET norm_units = 20,
    norm_aisles = 2,
    caption = '3 sections: Left (5) · Center (10) · Right (5) — row 5 left=4; row 9 seats 165 & 176 sit in the aisle columns — 181 seats'
WHERE id = 2;

-- 2) Rebuild slots for rows 22–30 (floor 2)
DELETE FROM act_seating_slot WHERE row_id BETWEEN 22 AND 30;

INSERT INTO act_seating_slot (row_id, sort_order, type, seat_count, units) VALUES
-- rows 1–4 (22–25): 5 + 10 + 5
(22,1,'seat',5,5),  (22,2,'aisle',0,0), (22,3,'seat',10,10), (22,4,'aisle',0,0), (22,5,'seat',5,5),
(23,1,'seat',5,5),  (23,2,'aisle',0,0), (23,3,'seat',10,10), (23,4,'aisle',0,0), (23,5,'seat',5,5),
(24,1,'seat',5,5),  (24,2,'aisle',0,0), (24,3,'seat',10,10), (24,4,'aisle',0,0), (24,5,'seat',5,5),
(25,1,'seat',5,5),  (25,2,'aisle',0,0), (25,3,'seat',10,10), (25,4,'aisle',0,0), (25,5,'seat',5,5),
-- row 5 (26): indent left (hidden 1) + 4 + 10 + 5 = 19 seats, 20 units
(26,1,'hidden',0,1),(26,2,'seat',4,4),  (26,3,'aisle',0,0), (26,4,'seat',10,10), (26,5,'aisle',0,0), (26,6,'seat',5,5),
-- rows 6–8 (27–29): 5 + 10 + 5
(27,1,'seat',5,5),  (27,2,'aisle',0,0), (27,3,'seat',10,10), (27,4,'aisle',0,0), (27,5,'seat',5,5),
(28,1,'seat',5,5),  (28,2,'aisle',0,0), (28,3,'seat',10,10), (28,4,'aisle',0,0), (28,5,'seat',5,5),
(29,1,'seat',5,5),  (29,2,'aisle',0,0), (29,3,'seat',10,10), (29,4,'aisle',0,0), (29,5,'seat',5,5),
-- row 9 (30): 5 + 165 + 10 + 176 + 5 = 22 — 165/176 occupy aisle columns (1 unit each)
(30,1,'seat',5,5),  (30,2,'seat',1,1),  (30,3,'seat',10,10), (30,4,'seat',1,1),  (30,5,'seat',5,5);

-- row 9: no aisle divs (165/176 ARE the aisle-column seats)
UPDATE act_seating_row SET no_aisle = 1 WHERE id = 30;

-- 3) Rebuild seats floor 2 → 181 (none occupied at migration time)
DELETE FROM act_seating_seat WHERE floor_id = 2;

INSERT INTO act_seating_seat (floor_id, row_id, seat_number)
SELECT 2,
  CASE
    WHEN n <= 20  THEN 22
    WHEN n <= 40  THEN 23
    WHEN n <= 60  THEN 24
    WHEN n <= 80  THEN 25
    WHEN n <= 99  THEN 26
    WHEN n <= 119 THEN 27
    WHEN n <= 139 THEN 28
    WHEN n <= 159 THEN 29
    ELSE 30
  END AS row_id,
  n
FROM (
  SELECT @r := @r + 1 AS n
  FROM information_schema.columns a
  CROSS JOIN information_schema.columns b
  CROSS JOIN (SELECT @r := 0) init
  LIMIT 181
) seq;

-- 4) Capacity floor 2: 171 → 181
UPDATE set_xmas_floor SET capacity = 181 WHERE floor = 2;

SET FOREIGN_KEY_CHECKS = 1;
