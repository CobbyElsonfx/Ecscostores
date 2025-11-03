<?php
/**
 * Setup SMS Templates Database Table
 * Creates table for storing dynamic SMS templates for all services
 */

require_once 'config.php';

// Create sms_templates table
$sql = "CREATE TABLE IF NOT EXISTS `sms_templates` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `template_type` VARCHAR(100) NOT NULL COMMENT 'Type: waec_pins, subscription_credentials, dstv_confirmation, balance_topup, etc.',
    `template_name` VARCHAR(255) NOT NULL COMMENT 'Human-readable name',
    `sms_template` TEXT NOT NULL COMMENT 'SMS message template with placeholders',
    `email_subject` VARCHAR(255) DEFAULT NULL COMMENT 'Email subject template',
    `email_template` TEXT DEFAULT NULL COMMENT 'Email HTML template',
    `placeholders` TEXT DEFAULT NULL COMMENT 'JSON array of available placeholders',
    `description` TEXT DEFAULT NULL COMMENT 'Description of template usage',
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `template_type` (`template_type`),
    KEY `is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if (mysqli_query($conn, $sql)) {
    echo "SMS Templates table created successfully!\n";
} else {
    echo "Error creating table: " . mysqli_error($conn) . "\n";
    exit;
}

// Insert default templates
$defaultTemplates = [
    [
        'template_type' => 'waec_pins',
        'template_name' => 'WAEC Result Checker Pins',
        'sms_template' => "Hello {customer_name},\n\nYour WAEC {exam_type} result checker pins are ready!\n\nOrder Reference: {order_reference}\nPin Codes: {pin_codes}\n\nVisit waecdirect.org to check your results.\n\nThank you for choosing {site_name}!",
        'email_subject' => 'Your WAEC Result Checker Pins - Order #{order_reference}',
        'placeholders' => json_encode([
            '{customer_name}', '{exam_type}', '{order_reference}', '{pin_codes}', '{site_name}', '{order_date}'
        ]),
        'description' => 'Template for sending WAEC result checker pins to customers via SMS/Email'
    ],
    [
        'template_type' => 'subscription_credentials',
        'template_name' => 'Subscription Service Credentials',
        'sms_template' => "Hello {customer_name},\n\nYour {service_name} subscription is ready!\n\nOrder: {order_reference}\nPackage: {package_name}\nDuration: {duration}\n\nUsername: {username}\nPassword: {password}\n{additional_credentials}\n\nThank you for choosing {site_name}!",
        'email_subject' => 'Your {service_name} Subscription - Order #{order_reference}',
        'placeholders' => json_encode([
            '{customer_name}', '{service_name}', '{order_reference}', '{package_name}', '{duration}', 
            '{username}', '{password}', '{email}', '{additional_info}', '{site_name}', '{order_date}'
        ]),
        'description' => 'Template for sending subscription service credentials (Netflix, Apple Music, etc.)'
    ],
    [
        'template_type' => 'dstv_confirmation',
        'template_name' => 'DSTV Subscription Confirmation',
        'sms_template' => "Hello {customer_name},\n\nYour DSTV {package_name} subscription has been activated!\n\nOrder Reference: {order_reference}\nSmart Card: {smartcard_number}\nAmount: GHS {amount}\n\nYour subscription is now active. Thank you for choosing {site_name}!",
        'email_subject' => 'Your DSTV Subscription Confirmation - Order #{order_reference}',
        'placeholders' => json_encode([
            '{customer_name}', '{package_name}', '{order_reference}', '{smartcard_number}', 
            '{amount}', '{site_name}', '{order_date}', '{customer_phone}'
        ]),
        'description' => 'Template for DSTV subscription confirmation notifications'
    ],
    [
        'template_type' => 'balance_topup',
        'template_name' => 'Balance Top-up Confirmation',
        'sms_template' => "Hello {username},\n\nYour account has been credited!\n\nAmount: GHS {amount}\nNew Balance: GHS {balance}\nReference: {reference}\n\nThank you for using {site_name}!",
        'email_subject' => 'Account Credit - GHS {amount}',
        'placeholders' => json_encode([
            '{username}', '{amount}', '{balance}', '{reference}', '{site_name}', '{date}'
        ]),
        'description' => 'Template for balance top-up confirmation notifications'
    ],
    [
        'template_type' => 'service_order',
        'template_name' => 'Service Order Confirmation',
        'sms_template' => "Hello {customer_name},\n\nYour {service_name} order has been received!\n\nOrder Reference: {order_reference}\nPackage: {package_name}\nAmount: GHS {amount}\n\nWe'll process your order shortly. Thank you for choosing {site_name}!",
        'email_subject' => 'Service Order Confirmation - #{order_reference}',
        'placeholders' => json_encode([
            '{customer_name}', '{service_name}', '{order_reference}', '{package_name}', 
            '{amount}', '{site_name}', '{order_date}', '{customer_phone}'
        ]),
        'description' => 'Template for regular service order confirmations'
    ],
    [
        'template_type' => 'payment_confirmation',
        'template_name' => 'Payment Confirmation',
        'sms_template' => "Hello {customer_name},\n\nPayment confirmed!\n\nAmount: GHS {amount}\nReference: {reference}\nDate: {date}\n\nThank you for your payment!",
        'email_subject' => 'Payment Confirmation - #{reference}',
        'placeholders' => json_encode([
            '{customer_name}', '{amount}', '{reference}', '{date}', '{site_name}'
        ]),
        'description' => 'Template for payment confirmation notifications'
    ],
    [
        'template_type' => 'order_processing',
        'template_name' => 'Order Processing Notification',
        'sms_template' => "Hello {customer_name},\n\nYour order {order_reference} is being processed.\n\nWe'll notify you once it's completed.\n\nThank you for choosing {site_name}!",
        'email_subject' => 'Order Processing - #{order_reference}',
        'placeholders' => json_encode([
            '{customer_name}', '{order_reference}', '{order_type}', '{site_name}', '{order_date}'
        ]),
        'description' => 'Template for order processing notifications'
    ],
    [
        'template_type' => 'order_completed',
        'template_name' => 'Order Completed Notification',
        'sms_template' => "Hello {customer_name},\n\nYour order {order_reference} has been completed!\n\n{order_details}\n\nThank you for choosing {site_name}!",
        'email_subject' => 'Order Completed - #{order_reference}',
        'placeholders' => json_encode([
            '{customer_name}', '{order_reference}', '{order_details}', '{site_name}', '{completion_date}'
        ]),
        'description' => 'Template for order completion notifications'
    ]
];

foreach ($defaultTemplates as $template) {
    // Check if template already exists
    $checkStmt = $conn->prepare("SELECT id FROM sms_templates WHERE template_type = ?");
    $checkStmt->bind_param("s", $template['template_type']);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows == 0) {
        // Insert new template
        $insertStmt = $conn->prepare("
            INSERT INTO sms_templates (
                template_type, template_name, sms_template, email_subject, 
                placeholders, description, is_active
            ) VALUES (?, ?, ?, ?, ?, ?, 1)
        ");
        $insertStmt->bind_param(
            "ssssss",
            $template['template_type'],
            $template['template_name'],
            $template['sms_template'],
            $template['email_subject'],
            $template['placeholders'],
            $template['description']
        );
        
        if ($insertStmt->execute()) {
            echo "Default template '{$template['template_name']}' created successfully!\n";
        } else {
            echo "Error creating template '{$template['template_name']}': " . $insertStmt->error . "\n";
        }
        $insertStmt->close();
    } else {
        echo "Template '{$template['template_name']}' already exists, skipping...\n";
    }
    $checkStmt->close();
}

echo "\nSMS Templates setup completed!\n";


