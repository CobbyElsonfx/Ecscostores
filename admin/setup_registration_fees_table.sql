-- =====================================================
-- Registration Fees Settings Table Setup
-- Production Ready SQL
-- =====================================================

-- Create registration_fees table
CREATE TABLE IF NOT EXISTS `registration_fees` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `role` VARCHAR(50) NOT NULL,
    `fee_amount` DECIMAL(10, 2) DEFAULT 0.00,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `role` (`role`),
    KEY `is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create registration_orders table to track pending registrations
CREATE TABLE IF NOT EXISTS `registration_orders` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `order_reference` VARCHAR(100) NOT NULL,
    `username` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` VARCHAR(50) NOT NULL,
    `fee_amount` DECIMAL(10, 2) NOT NULL,
    `status` ENUM('pending', 'paid', 'completed', 'failed', 'cancelled') DEFAULT 'pending',
    `payment_reference` VARCHAR(255) DEFAULT NULL,
    `payment_gateway` VARCHAR(50) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `order_reference` (`order_reference`),
    UNIQUE KEY `email` (`email`),
    KEY `status` (`status`),
    KEY `payment_reference` (`payment_reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default registration fees (0 for all roles - free by default)
INSERT IGNORE INTO `registration_fees` (`role`, `fee_amount`, `is_active`) VALUES
('agent', 0.00, 0),
('customer', 0.00, 0),
('super_agent', 0.00, 0);

-- Verify the setup
SELECT * FROM `registration_fees` ORDER BY role;







