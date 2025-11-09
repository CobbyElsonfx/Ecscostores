<?php
// DSTV Notification Manager - Uses existing NotificationManager for SMS/Email
class DSTVNotificationManager {
    private $conn;
    private $notificationManager;
    private $templateManager;
    
    public function __construct($connection) {
        $this->conn = $connection;
        // Use the existing NotificationManager for SMS/Email functionality
        require_once __DIR__ . '/NotificationManager.php';
        require_once __DIR__ . '/SMSTemplateManager.php';
        $this->notificationManager = new NotificationManager($connection);
        $this->templateManager = new SMSTemplateManager($connection);
    }
    
    /**
     * Send DSTV credentials to customer via SMS and/or Email
     */
    public function sendCredentialsToCustomer($order_id, $credentials, $delivery_method = 'both') {
        // Get order details
        $order = $this->getOrderDetails($order_id);
        if (!$order) {
            return false;
        }
        
        $success = true;
        
        // Send SMS if requested
        if ($delivery_method === 'sms' || $delivery_method === 'both') {
            $sms_sent = $this->sendSMS($order['customer_phone'], $order, $credentials);
            if (!$sms_sent) {
                $success = false;
            }
        }
        
        // Send Email if requested
        if ($delivery_method === 'email' || $delivery_method === 'both') {
            $email_sent = $this->sendEmail($order['customer_email'], $order, $credentials);
            if (!$email_sent) {
                $success = false;
            }
        }
        
        return $success;
    }
    
    /**
     * Get order details
     */
    private function getOrderDetails($order_id) {
        $stmt = $this->conn->prepare("SELECT * FROM dstv_orders WHERE id = ?");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $order = $result->fetch_assoc();
        $stmt->close();
        
        return $order;
    }
    
    /**
     * Send SMS notification using existing NotificationManager
     */
    private function sendSMS($phone, $order, $credentials) {
        // Create SMS message
        $message = $this->createSMSMessage($order, $credentials);
        
        // Clean and format phone number
        $phone = preg_replace('/\D/', '', $phone);
        // Handle Ghana phone numbers - ensure proper format
        if (strlen($phone) == 10 && substr($phone, 0, 1) == '0') {
            $phone = '233' . substr($phone, 1);
        } elseif (strlen($phone) == 9) {
            $phone = '233' . $phone;
        } elseif (strpos($phone, '233') !== 0) {
            $phone = '233' . $phone;
        }
        
        // Use the existing NotificationManager's SMS functionality
        try {
            error_log("DSTV SMS attempt: Phone=" . $phone . ", Message length=" . strlen($message));
            $result = $this->notificationManager->testSMS($phone, $message);
            if ($result) {
                error_log("DSTV SMS sent successfully to: $phone");
            } else {
                error_log("DSTV SMS sending failed for phone: $phone");
            }
            return $result;
        } catch (Exception $e) {
            error_log("DSTV SMS sending failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send Email notification using existing NotificationManager
     */
    private function sendEmail($email, $order, $credentials) {
        // Get template for email subject
        $template = $this->templateManager->getTemplate('dstv_confirmation');
        if ($template && !empty($template['email_subject'])) {
            $processed = $this->templateManager->processTemplate($template, [
                'customer_name' => $order['customer_name'],
                'package_name' => $order['dstv_package'],
                'order_reference' => $order['order_reference'],
                'order_date' => date('Y-m-d H:i:s')
            ]);
            $subject = $processed['email_subject'];
        } else {
            $subject = "Your DSTV Subscription - Order #{$order['order_reference']}";
        }
        
        $message = $this->createEmailMessage($order, $credentials);
        
        // Use the existing NotificationManager's email functionality
        try {
            $email_sent = $this->notificationManager->sendEmail($email, $subject, $message);
            
            if ($email_sent) {
                error_log("DSTV Email sent successfully to: $email");
            } else {
                error_log("DSTV Email sending failed to: $email");
            }
            
            return $email_sent;
        } catch (Exception $e) {
            error_log("DSTV Email sending failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create SMS message using dynamic template
     */
    private function createSMSMessage($order, $credentials) {
        // Format credentials text for better readability
        $credentials_text = is_array($credentials) ? implode("\n", $credentials) : $credentials;
        
        // Get template from database
        $template = $this->templateManager->getTemplate('dstv_confirmation');
        
        if ($template) {
            // Use dynamic template
            $processed = $this->templateManager->processTemplate($template, [
                'customer_name' => $order['customer_name'],
                'package_name' => $order['dstv_package'],
                'order_reference' => $order['order_reference'],
                'smartcard_number' => $order['smartcard_number'] ?? '',
                'amount' => number_format($order['amount'], 2),
                'credentials' => $credentials_text,
                'order_date' => date('Y-m-d H:i:s')
            ]);
            return $processed['sms'];
        } else {
            // Fallback to default if template not found
            $message = "Hello {$order['customer_name']},\n\n";
            $message .= "Your DSTV {$order['dstv_package']} subscription is ready!\n\n";
            $message .= "Order Reference: {$order['order_reference']}\n";
            $message .= "Smartcard: {$order['smartcard_number']}\n";
            $message .= "Amount: GHC {$order['amount']}\n\n";
            
            if (!empty($credentials_text)) {
                $message .= "Credentials:\n";
                $message .= $credentials_text . "\n\n";
            }
            
            $message .= "Thank you for choosing Escostores!";
            return $message;
        }
    }
    
    /**
     * Create Email message using dynamic template
     */
    private function createEmailMessage($order, $credentials) {
        // Format credentials text for better readability
        $credentials_text = is_array($credentials) ? implode("\n", $credentials) : $credentials;
        
        // Get template from database
        $template = $this->templateManager->getTemplate('dstv_confirmation');
        
        if ($template && !empty($template['email_template'])) {
            // Use dynamic email template
            $processed = $this->templateManager->processTemplate($template, [
                'customer_name' => $order['customer_name'],
                'package_name' => $order['dstv_package'],
                'order_reference' => $order['order_reference'],
                'smartcard_number' => $order['smartcard_number'] ?? '',
                'amount' => number_format($order['amount'], 2),
                'credentials' => $credentials_text,
                'order_date' => date('Y-m-d H:i:s')
            ]);
            return $processed['email_body'];
        }
        
        // Fallback to plain text if template not found
        $message = "Hello {$order['customer_name']},\n\n";
        $message .= "Your DSTV {$order['dstv_package']} subscription is ready!\n\n";
        $message .= "Order Reference: {$order['order_reference']}\n";
        $message .= "Smartcard Number: {$order['smartcard_number']}\n";
        $message .= "Amount: GHC {$order['amount']}\n\n";
        
        if (!empty($credentials_text)) {
            $message .= "Credentials:\n{$credentials_text}\n\n";
        }
        
        $message .= "Thank you for choosing Escostores!";
        return $message;
    }
}
?>

