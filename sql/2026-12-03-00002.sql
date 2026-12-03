-- Ganti caption divider seating: "Back area / FoH (Seats 309–312)" -> "Back Area"
-- Kompatibel MySQL 5.7 / 8.0.

SET NAMES utf8mb4;

UPDATE `act_seating_row`
SET `divider_caption` = 'Back Area'
WHERE `id` = 20
  AND (`divider_caption` LIKE 'Back area%' OR `divider_caption` LIKE 'Back Area%');
