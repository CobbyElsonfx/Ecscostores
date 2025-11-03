-- SQL Script to update network_type ENUM in agent_orders table
-- This adds 'big_time' to the existing ENUM values
-- Run this on your production database

-- Update agent_orders table to include 'big_time' in network_type ENUM
ALTER TABLE `agent_orders` 
MODIFY COLUMN `network_type` ENUM('mtn', 'telecel', 'airtel_tigo', 'big_time') NOT NULL;

-- Verify the update (optional - you can run this to confirm the change)
-- SHOW COLUMNS FROM `agent_orders` WHERE Field = 'network_type';



