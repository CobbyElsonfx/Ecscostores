-- =====================================================
-- DSTV Packages Table Setup Script
-- Production Ready SQL
-- Run this script in your production database
-- =====================================================

-- Create DSTV Packages Table
CREATE TABLE IF NOT EXISTS `dstv_packages` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `package_name` VARCHAR(255) NOT NULL,
    `package_description` TEXT DEFAULT NULL,
    `price` DECIMAL(10, 2) NOT NULL,
    `sort_order` INT(11) DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `package_name` (`package_name`),
    KEY `is_active` (`is_active`),
    KEY `sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add missing columns if table already exists (for existing installations)
-- Check and add package_description if missing
SET @dbname = DATABASE();
SET @tablename = 'dstv_packages';
SET @columnname = 'package_description';
SET @preparedStatement = (SELECT IF(
    (
        SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
        WHERE
            (TABLE_SCHEMA = @dbname)
            AND (TABLE_NAME = @tablename)
            AND (COLUMN_NAME = @columnname)
    ) > 0,
    'SELECT 1',
    CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' TEXT DEFAULT NULL AFTER package_name')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Add sort_order if missing
SET @columnname = 'sort_order';
SET @preparedStatement = (SELECT IF(
    (
        SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
        WHERE
            (TABLE_SCHEMA = @dbname)
            AND (TABLE_NAME = @tablename)
            AND (COLUMN_NAME = @columnname)
    ) > 0,
    'SELECT 1',
    CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' INT(11) DEFAULT 0 AFTER price')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Add is_active if missing
SET @columnname = 'is_active';
SET @preparedStatement = (SELECT IF(
    (
        SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
        WHERE
            (TABLE_SCHEMA = @dbname)
            AND (TABLE_NAME = @tablename)
            AND (COLUMN_NAME = @columnname)
    ) > 0,
    'SELECT 1',
    CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' TINYINT(1) DEFAULT 1 AFTER sort_order')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Insert Default DSTV Packages
-- Using INSERT IGNORE to prevent duplicates if run multiple times
INSERT IGNORE INTO `dstv_packages` (`package_name`, `package_description`, `price`, `sort_order`, `is_active`) VALUES
('DSTV Premium', 'Premium entertainment with all channels', 299.00, 1, 1),
('DSTV Compact Plus', 'Great variety of channels', 149.00, 2, 1),
('DSTV Compact', 'Popular choice for families', 99.00, 3, 1),
('DSTV Confam', 'Family entertainment package', 79.00, 4, 1),
('DSTV Family', 'Family package', 69.00, 5, 1),
('DSTV Yanga', 'Sports and entertainment', 49.00, 6, 1),
('DSTV Access', 'Basic entertainment package', 39.00, 7, 1),
('DSTV Padi', 'Basic entertainment package', 29.00, 8, 1);

-- Update existing packages if table already has data (optional - uncomment if needed)
-- UPDATE `dstv_packages` SET 
--     `package_description` = CASE 
--         WHEN `package_name` = 'DSTV Premium' THEN 'Premium entertainment with all channels'
--         WHEN `package_name` = 'DSTV Compact Plus' THEN 'Great variety of channels'
--         WHEN `package_name` = 'DSTV Compact' THEN 'Popular choice for families'
--         WHEN `package_name` = 'DSTV Confam' THEN 'Family entertainment package'
--         WHEN `package_name` = 'DSTV Family' THEN 'Family package'
--         WHEN `package_name` = 'DSTV Yanga' THEN 'Sports and entertainment'
--         WHEN `package_name` = 'DSTV Access' THEN 'Basic entertainment package'
--         WHEN `package_name` = 'DSTV Padi' THEN 'Basic entertainment package'
--     END,
--     `price` = CASE 
--         WHEN `package_name` = 'DSTV Premium' THEN 299.00
--         WHEN `package_name` = 'DSTV Compact Plus' THEN 149.00
--         WHEN `package_name` = 'DSTV Compact' THEN 99.00
--         WHEN `package_name` = 'DSTV Confam' THEN 79.00
--         WHEN `package_name` = 'DSTV Family' THEN 69.00
--         WHEN `package_name` = 'DSTV Yanga' THEN 49.00
--         WHEN `package_name` = 'DSTV Access' THEN 39.00
--         WHEN `package_name` = 'DSTV Padi' THEN 29.00
--     END,
--     `sort_order` = CASE 
--         WHEN `package_name` = 'DSTV Premium' THEN 1
--         WHEN `package_name` = 'DSTV Compact Plus' THEN 2
--         WHEN `package_name` = 'DSTV Compact' THEN 3
--         WHEN `package_name` = 'DSTV Confam' THEN 4
--         WHEN `package_name` = 'DSTV Family' THEN 5
--         WHEN `package_name` = 'DSTV Yanga' THEN 6
--         WHEN `package_name` = 'DSTV Access' THEN 7
--         WHEN `package_name` = 'DSTV Padi' THEN 8
--     END
-- WHERE `package_name` IN ('DSTV Premium', 'DSTV Compact Plus', 'DSTV Compact', 'DSTV Confam', 'DSTV Family', 'DSTV Yanga', 'DSTV Access', 'DSTV Padi');

-- Verify the setup
SELECT 
    COUNT(*) as total_packages,
    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_packages,
    MIN(price) as min_price,
    MAX(price) as max_price,
    AVG(price) as avg_price
FROM `dstv_packages`;

-- Display all packages
SELECT 
    id,
    package_name,
    package_description,
    price,
    sort_order,
    is_active,
    created_at
FROM `dstv_packages`
ORDER BY sort_order, package_name;

-- =====================================================
-- Script completed successfully!
-- =====================================================

