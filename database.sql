-- KostyumLumina: Costume Rental | database.sql
-- Developer: Jonafe Estrada (BSIT-3B)

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `returns`;
DROP TABLE IF EXISTS `rentals`;
DROP TABLE IF EXISTS `costumes`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `users` (
  `id`       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(30)  NOT NULL,
  `name`     VARCHAR(100) NOT NULL,
  `email`    VARCHAR(120) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role`     ENUM('staff','customer') NOT NULL DEFAULT 'customer',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `costumes` (
  `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `costume_name`        VARCHAR(100) NOT NULL,
  `size`                ENUM('XS','S','M','L','XL') NOT NULL DEFAULT 'M',
  `daily_rate`          DECIMAL(10,2) NOT NULL,
  `deposit`             DECIMAL(10,2) NOT NULL,
  `description`         TEXT NULL,
  `availability_status` ENUM('available','reserved','rented','maintenance') NOT NULL DEFAULT 'available',
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_costume_rate`    CHECK (`daily_rate` > 0),
  CONSTRAINT `chk_costume_deposit` CHECK (`deposit` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `rentals` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id`  INT UNSIGNED NOT NULL,
  `costume_id`   INT UNSIGNED NOT NULL,
  `rental_date`  DATE NOT NULL,
  `due_date`     DATE NOT NULL,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `status`       ENUM('reserved','rented','returned','cancelled') NOT NULL DEFAULT 'reserved',
  PRIMARY KEY (`id`),
  KEY `idx_rentals_customer` (`customer_id`),
  KEY `idx_rentals_costume`  (`costume_id`),
  CONSTRAINT `fk_rentals_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_rentals_costume`  FOREIGN KEY (`costume_id`)  REFERENCES `costumes` (`id`),
  CONSTRAINT `chk_rental_dates` CHECK (`due_date` > `rental_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `returns` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rental_id`      INT UNSIGNED NOT NULL,
  `return_date`    DATE NOT NULL,
  `item_condition` ENUM('good','damaged','lost') NOT NULL DEFAULT 'good',
  `late_fee`       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `damage_charge`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `refund_amount`  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_returns_rental` (`rental_id`),
  CONSTRAINT `fk_returns_rental` FOREIGN KEY (`rental_id`) REFERENCES `rentals` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- SAMPLE DATA (admin -> admin@123, students -> student@123)
INSERT INTO `users` (`id`,`username`,`name`,`email`,`password`,`role`) VALUES
(1,'admin',    'Shop Admin',     'admin@kostyumlumina.test',   '$2y$10$otkmKTNSq1N4QOiRDADiWOyDGo0.VMbs45SoCG1Zwi2rsnSSmlYhC','staff'),
(2,'2026-0001','Maria Santos',   'maria.santos@student.test',  '$2y$10$CaYPcAgJQ36HlSBu/KVMu.lRgzjxrRZXs5tnm6R6F1V/3kbiXbxci','customer'),
(3,'2026-0002','Juan Dela Cruz', 'juan.delacruz@student.test', '$2y$10$CaYPcAgJQ36HlSBu/KVMu.lRgzjxrRZXs5tnm6R6F1V/3kbiXbxci','customer'),
(4,'2026-0003','Ana Reyes',      'ana.reyes@student.test',     '$2y$10$CaYPcAgJQ36HlSBu/KVMu.lRgzjxrRZXs5tnm6R6F1V/3kbiXbxci','customer'),
(5,'2026-0004','Pedro Garcia',   'pedro.garcia@student.test',  '$2y$10$CaYPcAgJQ36HlSBu/KVMu.lRgzjxrRZXs5tnm6R6F1V/3kbiXbxci','customer'),
(6,'2026-0005','Liza Mendoza',   'liza.mendoza@student.test',  '$2y$10$CaYPcAgJQ36HlSBu/KVMu.lRgzjxrRZXs5tnm6R6F1V/3kbiXbxci','customer');

INSERT INTO `costumes` (`id`,`costume_name`,`size`,`daily_rate`,`deposit`,`description`,`availability_status`) VALUES
(1,'Barong Tagalog Set',          'M',150.00,500.00,'Formal barong with black pants. Good for Buwan ng Wika.','rented'),
(2,'Baro''t Saya',                'S',180.00,600.00,'Traditional baro with patadyong skirt.',                  'rented'),
(3,'Maria Clara Gown',            'M',250.00,800.00,'Full Maria Clara gown with panuelo.',                     'available'),
(4,'Bayanihan Folk Dance Costume','L',200.00,500.00,'Colorful folk dance set for school programs.',            'reserved'),
(5,'Jose Rizal Costume',          'M',160.00,500.00,'Black suit set with bow tie for Rizal Day programs.',     'available'),
(6,'Tinikling Costume',           'S',120.00,400.00,'Light costume made for the Tinikling dance.',             'available'),
(7,'Pandanggo sa Ilaw Costume',   'M',140.00,450.00,'Torn hem, being repaired.',                               'maintenance');

INSERT INTO `rentals` (`id`,`customer_id`,`costume_id`,`rental_date`,`due_date`,`total_amount`,`status`) VALUES
(1,2,1,'2026-11-20','2026-11-25', 750.00,'rented'),
(2,3,2,'2026-11-28','2026-12-02', 720.00,'rented'),
(3,4,3,'2026-11-10','2026-11-12', 500.00,'returned'),
(4,5,4,'2026-12-05','2026-12-07', 400.00,'reserved');

INSERT INTO `returns` (`id`,`rental_id`,`return_date`,`item_condition`,`late_fee`,`damage_charge`,`refund_amount`) VALUES
(1,3,'2026-11-14','damaged',500.00,200.00,100.00);