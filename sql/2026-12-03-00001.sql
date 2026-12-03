-- Booking type Private/Public + Max Responses + tabel response undangan.
-- Private: form 1x isi (HP + jumlah hadir). Public: banyak responden s/d max_responses,
-- kuota kursi = seats * max_responses.
-- Kompatibel MySQL 5.7 / 8.0 (InnoDB).

SET NAMES utf8mb4;

ALTER TABLE `act_xmas_booking`
  ADD COLUMN `type` ENUM('private','public') NOT NULL DEFAULT 'private' AFTER `keterangan`,
  ADD COLUMN `max_responses` SMALLINT NULL DEFAULT NULL AFTER `seats`;

CREATE TABLE IF NOT EXISTS `act_xmas_booking_response` (
  `responseid` BIGINT NOT NULL AUTO_INCREMENT,
  `bookingid` BIGINT NOT NULL,
  `name` VARCHAR(100) NULL DEFAULT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `seats` SMALLINT NOT NULL DEFAULT 1,
  `created_date` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`responseid`),
  KEY `idx_booking` (`bookingid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
