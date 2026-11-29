-- KostyumLumina: Costume Rental System
-- MySQL / MariaDB database

-- User accounts for shop staff and customers.
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL COMMENT 'Store a securely hashed password, never plain text.',
    role ENUM('shop_staff', 'customer') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Costumes available for rental.
CREATE TABLE IF NOT EXISTS costumes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    costume_name VARCHAR(150) NOT NULL,
    size VARCHAR(50) NOT NULL,
    daily_rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    deposit DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    description TEXT NULL,
    availability_status ENUM('available', 'rented', 'unavailable') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_costumes_daily_rate CHECK (daily_rate >= 0),
    CONSTRAINT chk_costumes_deposit CHECK (deposit >= 0)
) ENGINE=InnoDB;

-- Each rental belongs to one customer and one costume.
CREATE TABLE IF NOT EXISTS rentals (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    costume_id INT UNSIGNED NOT NULL,
    rental_date DATE NOT NULL,
    due_date DATE NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('reserved', 'ongoing', 'returned', 'cancelled') NOT NULL DEFAULT 'reserved',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_rentals_customer
        FOREIGN KEY (customer_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_rentals_costume
        FOREIGN KEY (costume_id) REFERENCES costumes(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_rentals_dates CHECK (due_date >= rental_date),
    CONSTRAINT chk_rentals_total_amount CHECK (total_amount >= 0),
    INDEX idx_rentals_customer (customer_id),
    INDEX idx_rentals_costume (costume_id),
    INDEX idx_rentals_status (status),
    INDEX idx_rentals_dates (rental_date, due_date)
) ENGINE=InnoDB;

-- Return details and deductions from the costume's original deposit.
CREATE TABLE IF NOT EXISTS `returns` (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rental_id INT UNSIGNED NOT NULL UNIQUE,
    return_date DATE NOT NULL,
    `condition` ENUM('good', 'damaged') NOT NULL DEFAULT 'good',
    late_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    damage_charge DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    refund_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_returns_rental
        FOREIGN KEY (rental_id) REFERENCES rentals(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_returns_late_fee CHECK (late_fee >= 0),
    CONSTRAINT chk_returns_damage_charge CHECK (damage_charge >= 0),
    CONSTRAINT chk_returns_refund_amount CHECK (refund_amount >= 0),
    INDEX idx_returns_return_date (return_date)
) ENGINE=InnoDB;

-- refund_amount should be calculated by the application as:
-- costume deposit - late_fee - damage_charge (minimum refund: 0.00).
-- The late-fee rate and damage assessment are not specified in the system description.
