-- Floor 1 final layout (313 seats, 20 rows incl empty row) — match gambar + iterasi user
-- Asumsi server masih state LAMA (21 rows, 312 seats) — jalankan 2026-12-07-00002-rollback.sql dulu jika pernah apply versi lama
-- Dependency: kolom force_forward ditambahkan di sini; layout.php harus ikut deploy
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 0) Clear occupied floor1
UPDATE act_seating_seat SET attendeeid=NULL, registrationid=NULL, bookingid=NULL, assigned_by=NULL, assigned_date=NULL WHERE floor_id=1 AND (attendeeid IS NOT NULL OR bookingid IS NOT NULL);

-- 1) force_forward column (server lama belum punya; jika error duplicate column, skip)
ALTER TABLE act_seating_row ADD COLUMN force_forward TINYINT(1) NOT NULL DEFAULT 0 AFTER no_aisle;
-- 2) Floor norms + caption
UPDATE act_seating_floor SET norm_units=20, norm_aisles=3, start_number=1, caption='4 blocks | rows 6/11 indent left | back area after 249 (pillars + sound system) | 313 seats' WHERE id=1;

-- 3) Delete ALL floor1 rows (cascade slots+seats via FK/ explicit)
DELETE s FROM act_seating_slot s JOIN act_seating_row r ON r.id=s.row_id WHERE r.floor_id=1;
DELETE FROM act_seating_seat WHERE floor_id=1;
DELETE FROM act_seating_row WHERE floor_id=1;

-- 4) Rows floor1 (final)
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (1,1,NULL,1,0,NULL,0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (2,1,NULL,2,0,NULL,0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (3,1,NULL,3,0,NULL,0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (4,1,NULL,4,0,NULL,0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (5,1,NULL,5,0,NULL,0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (6,1,NULL,6,0,NULL,0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (7,1,NULL,7,0,NULL,0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (8,1,NULL,8,0,NULL,0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (9,1,NULL,9,0,NULL,0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (10,1,NULL,10,0,NULL,0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (11,1,NULL,11,0,NULL,0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (12,1,NULL,12,0,NULL,0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (13,1,NULL,13,0,NULL,0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (14,1,NULL,14,0,'Back Area',0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (15,1,NULL,15,0,NULL,0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (31,1,' ',16,0,NULL,0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (16,1,NULL,18,0,NULL,0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (17,1,NULL,19,0,NULL,0);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (18,1,NULL,20,0,NULL,1);
INSERT INTO act_seating_row (id,floor_id,label,sort_order,no_aisle,divider_caption,force_forward) VALUES (32,1,NULL,21,0,NULL,0);

-- 5) Slots floor1 (final)
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (1,1,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (1,2,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (1,3,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (1,4,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (1,5,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (1,6,'seat',4,4);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (1,7,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (1,8,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (2,1,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (2,2,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (2,3,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (2,4,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (2,5,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (2,6,'seat',4,4);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (2,7,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (2,8,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (3,1,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (3,2,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (3,3,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (3,4,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (3,5,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (3,6,'seat',4,4);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (3,7,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (3,8,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (4,1,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (4,2,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (4,3,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (4,4,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (4,5,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (4,6,'seat',4,4);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (4,7,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (4,8,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (5,1,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (5,2,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (5,3,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (5,4,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (5,5,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (5,6,'seat',4,4);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (5,7,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (5,8,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (6,1,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (6,2,'seat',4,4);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (6,3,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (6,4,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (6,5,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (6,6,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (6,7,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (6,8,'seat',4,4);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (6,9,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (7,1,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (7,2,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (7,3,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (7,4,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (7,5,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (7,6,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (7,7,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (8,1,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (8,2,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (8,3,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (8,4,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (8,5,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (8,6,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (8,7,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (9,1,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (9,2,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (9,3,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (9,4,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (9,5,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (9,6,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (9,7,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (10,1,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (10,2,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (10,3,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (10,4,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (10,5,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (10,6,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (10,7,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (11,1,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (11,2,'seat',4,4);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (11,3,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (11,4,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (11,5,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (11,6,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (11,7,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (11,8,'seat',4,4);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (11,9,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (12,1,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (12,2,'seat',4,4);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (12,3,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (12,4,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (12,5,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (12,6,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (12,7,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (12,8,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (13,1,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (13,2,'seat',4,4);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (13,3,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (13,4,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (13,5,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (13,6,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (13,7,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (13,8,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (14,1,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (14,2,'seat',4,4);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (14,3,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (14,4,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (14,5,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (14,6,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (14,7,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (14,8,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (15,1,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (15,2,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (15,3,'seat',3,3);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (15,4,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (15,5,'seat',3,3);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (15,6,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (15,7,'seat',1,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (15,8,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (15,9,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (15,10,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (15,11,'seat',3,3);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (16,1,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (16,2,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (16,3,'seat',3,3);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (16,4,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (16,5,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (16,6,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (16,7,'seat',5,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (16,8,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (16,9,'seat',2,2);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (17,1,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (17,2,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (17,3,'seat',3,3);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (17,4,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (17,5,'hidden',0,4);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (17,6,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (17,7,'hidden',0,3);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (17,8,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (17,9,'hidden',0,3);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (17,10,'seat',2,2);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (18,1,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (18,2,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (18,3,'seat',3,3);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (18,4,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (18,5,'hidden',0,4);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (18,6,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (18,7,'hidden',0,7);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (31,1,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (31,2,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (31,3,'hidden',0,3);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (31,4,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (31,5,'hidden',0,3);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (31,6,'pillar',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (31,7,'hidden',0,2);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (31,8,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (31,9,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (31,10,'pillar',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (31,11,'hidden',0,4);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (31,12,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (31,13,'hidden',0,2);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (32,1,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (32,2,'hidden',0,1);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (32,3,'hidden',0,3);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (32,4,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (32,5,'hidden',0,5);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (32,6,'aisle',0,0);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (32,7,'hidden',0,2);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (32,8,'seat',7,7);
INSERT INTO act_seating_slot (row_id,sort_order,type,seat_count,units) VALUES (32,9,'hidden',0,1);

-- 6) Seats floor1 → 313 (row mapping by seat range)
INSERT INTO act_seating_seat (floor_id,row_id,seat_number)
SELECT 1,
  CASE
    WHEN n <= 19 THEN 1
    WHEN n <= 38 THEN 2
    WHEN n <= 57 THEN 3
    WHEN n <= 76 THEN 4
    WHEN n <= 95 THEN 5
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
    WHEN n <= 306 THEN 18
    WHEN n <= 313 THEN 32
    ELSE (SELECT MAX(id) FROM act_seating_row WHERE floor_id=1)
  END AS row_id,
  n
FROM (
  SELECT @r := @r + 1 AS n
  FROM information_schema.columns a
  CROSS JOIN information_schema.columns b
  CROSS JOIN (SELECT @r := 0) init
  LIMIT 313
) seq;

-- 7) Capacity 313
UPDATE set_xmas_floor SET capacity=313 WHERE floor=1;

SET FOREIGN_KEY_CHECKS = 1;
