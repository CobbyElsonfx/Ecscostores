-- Fix Email From Name: Update MegabyteHub to Escostores
-- Run this SQL query in your database to update the email sender name

UPDATE notification_config 
SET config_data = JSON_SET(
    config_data, 
    '$.from_name', 
    'Escostores'
)
WHERE type = 'email' 
AND (
    JSON_EXTRACT(config_data, '$.from_name') LIKE '%MegabyteHub%' 
    OR JSON_EXTRACT(config_data, '$.from_name') LIKE '%megabytehub%'
    OR JSON_EXTRACT(config_data, '$.from_name') LIKE '%Megabyte Hub%'
    OR JSON_EXTRACT(config_data, '$.from_name') IS NULL
);

-- Verify the update
SELECT 
    type,
    JSON_EXTRACT(config_data, '$.from_name') as from_name,
    JSON_EXTRACT(config_data, '$.from_email') as from_email
FROM notification_config 
WHERE type = 'email';



