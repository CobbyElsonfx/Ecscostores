-- =====================================================
-- Simple Fix for DSTV Packages Table
-- For MySQL versions that don't support IF NOT EXISTS
-- Run each ALTER statement individually
-- =====================================================

-- Step 1: Add package_description column if missing
-- (This will error if column exists - that's OK, just continue)
ALTER TABLE `dstv_packages` 
ADD COLUMN `package_description` TEXT DEFAULT NULL AFTER `package_name`;

-- Step 2: Add sort_order column if missing  
-- (This will error if column exists - that's OK, just continue)
ALTER TABLE `dstv_packages` 
ADD COLUMN `sort_order` INT(11) DEFAULT 0 AFTER `price`;

-- Step 3: Add is_active column if missing
-- (This will error if column exists - that's OK, just continue)
-- NOTE: If you get "Duplicate column name 'is_active'" error, skip this line and continue
ALTER TABLE `dstv_packages` 
ADD COLUMN `is_active` TINYINT(1) DEFAULT 1 AFTER `sort_order`;

-- Step 4: Insert Default DSTV Packages
INSERT IGNORE INTO `dstv_packages` (`package_name`, `package_description`, `price`, `sort_order`, `is_active`) VALUES
('DSTV Premium', 'Premium entertainment with all channels', 299.00, 1, 1),
('DSTV Compact Plus', 'Great variety of channels', 149.00, 2, 1),
('DSTV Compact', 'Popular choice for families', 99.00, 3, 1),
('DSTV Confam', 'Family entertainment package', 79.00, 4, 1),
('DSTV Family', 'Family package', 69.00, 5, 1),
('DSTV Yanga', 'Sports and entertainment', 49.00, 6, 1),
('DSTV Access', 'Basic entertainment package', 39.00, 7, 1),
('DSTV Padi', 'Basic entertainment package', 29.00, 8, 1);

-- Verify
SELECT * FROM `dstv_packages` ORDER BY sort_order;

