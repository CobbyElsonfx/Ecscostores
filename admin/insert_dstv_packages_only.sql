-- =====================================================
-- Insert DSTV Packages Only
-- Use this if columns already exist
-- =====================================================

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

-- Verify the packages were inserted
SELECT 
    id,
    package_name,
    package_description,
    price,
    sort_order,
    is_active
FROM `dstv_packages`
ORDER BY sort_order, package_name;

-- Check statistics
SELECT 
    COUNT(*) as total_packages,
    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_packages,
    MIN(price) as min_price,
    MAX(price) as max_price,
    AVG(price) as avg_price
FROM `dstv_packages`;







