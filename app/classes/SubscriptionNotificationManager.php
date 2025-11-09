<?php
// Subscription Notification Manager - Uses existing NotificationManager for SMS/Email
class SubscriptionNotificationManager {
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
     * Send payment confirmation notification to customer after successful payment
     */
    public function sendPaymentConfirmation($order_id, $amount, $reference) {
        // Get order details
        $order = $this->getOrderDetails($order_id);
        if (!$order) {
            error_log("SubscriptionNotificationManager: Order $order_id not found for payment confirmation");
            return false;
        }
        
        $success = true;
        $delivery_method = $order['delivery_method'] ?? 'both';
        
        // Send SMS if requested
        if (($delivery_method === 'sms' || $delivery_method === 'both') && !empty($order['customer_phone'])) {
            $sms_sent = $this->sendPaymentConfirmationSMS($order['customer_phone'], $order, $amount, $reference);
            if (!$sms_sent) {
                $success = false;
            }
        }
        
        // Send Email if requested
        if (($delivery_method === 'email' || $delivery_method === 'both') && !empty($order['customer_email'])) {
            $email_sent = $this->sendPaymentConfirmationEmail($order['customer_email'], $order, $amount, $reference);
            if (!$email_sent) {
                $success = false;
            }
        }
        
        return $success;
    }
    
    /**
     * Send subscription credentials to customer via SMS and/or Email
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
     * Get order details with service and package information
     */
    private function getOrderDetails($order_id) {
        $stmt = $this->conn->prepare("
            SELECT so.*, s.service_name, s.service_icon, s.service_color, 
                   sp.package_name, sp.duration, sp.requirements
            FROM subscription_orders so
            JOIN services s ON so.service_id = s.id
            JOIN service_packages sp ON so.package_id = sp.id
            WHERE so.id = ?
        ");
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
        
        // Use the existing NotificationManager's SMS functionality
        try {
            $result = $this->notificationManager->testSMS($phone, $message);
            return $result;
        } catch (Exception $e) {
            error_log("Subscription SMS sending failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send Email notification using existing NotificationManager
     */
    private function sendEmail($email, $order, $credentials) {
        // Get template for email subject
        $template = $this->templateManager->getTemplate('subscription_credentials');
        if ($template && !empty($template['email_subject'])) {
            $processed = $this->templateManager->processTemplate($template, [
                'customer_name' => $order['customer_name'],
                'service_name' => $order['service_name'],
                'order_reference' => $order['order_reference'],
                'order_date' => date('Y-m-d H:i:s')
            ]);
            $subject = $processed['email_subject'];
        } else {
            $subject = "Your {$order['service_name']} Subscription - Order #{$order['order_reference']}";
        }
        
        $message = $this->createEmailMessage($order, $credentials);
        
        // Use the existing NotificationManager's email functionality
        try {
            $email_sent = $this->notificationManager->sendEmail($email, $subject, $message);
            
            if ($email_sent) {
                error_log("Subscription Email sent successfully to: $email");
            } else {
                error_log("Subscription Email sending failed to: $email");
            }
            
            return $email_sent;
        } catch (Exception $e) {
            error_log("Subscription Email sending failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create SMS message using dynamic template
     */
    private function createSMSMessage($order, $credentials) {
        // Get template from database
        $template = $this->templateManager->getTemplate('subscription_credentials');
        
        // Build additional credentials string
        $additionalCredentials = '';
        if (!empty($credentials['email'])) {
            $additionalCredentials .= "\nEmail: {$credentials['email']}";
        }
        if (!empty($credentials['additional_info'])) {
            $additionalCredentials .= "\nInfo: {$credentials['additional_info']}";
        }
        
        if ($template) {
            // Use dynamic template
            $processed = $this->templateManager->processTemplate($template, [
                'customer_name' => $order['customer_name'],
                'service_name' => $order['service_name'],
                'order_reference' => $order['order_reference'],
                'package_name' => $order['package_name'],
                'duration' => $order['duration'],
                'username' => $credentials['username'] ?? '',
                'password' => $credentials['password'] ?? '',
                'additional_credentials' => $additionalCredentials,
                'order_date' => date('Y-m-d H:i:s')
            ]);
            return $processed['sms'];
        } else {
            // Fallback to default if template not found
            $message = "Hello {$order['customer_name']},\n\n";
            $message .= "Your {$order['service_name']} subscription is ready!\n\n";
            $message .= "Order: {$order['order_reference']}\n";
            $message .= "Package: {$order['package_name']}\n";
            $message .= "Duration: {$order['duration']}\n\n";
            
            if (!empty($credentials['username'])) {
                $message .= "Username: {$credentials['username']}\n";
            }
            if (!empty($credentials['password'])) {
                $message .= "Password: {$credentials['password']}\n";
            }
            if (!empty($credentials['email'])) {
                $message .= "Email: {$credentials['email']}\n";
            }
            
            if (!empty($credentials['additional_info'])) {
                $message .= "\nInfo: {$credentials['additional_info']}\n";
            }
            
            $message .= "\nThank you for choosing Escostores!";
            
            return $message;
        }
    }
    
    /**
     * Create Email message using dynamic template
     */
    private function createEmailMessage($order, $credentials) {
        // Get template from database
        $template = $this->templateManager->getTemplate('subscription_credentials');
        
        if ($template && !empty($template['email_template'])) {
            // Use dynamic email template
            $additionalCredentials = '';
            if (!empty($credentials['email'])) {
                $additionalCredentials .= "Email: {$credentials['email']}";
            }
            if (!empty($credentials['additional_info'])) {
                $additionalCredentials .= ($additionalCredentials ? ' | ' : '') . "Info: {$credentials['additional_info']}";
            }
            
            $processed = $this->templateManager->processTemplate($template, [
                'customer_name' => $order['customer_name'],
                'service_name' => $order['service_name'],
                'order_reference' => $order['order_reference'],
                'package_name' => $order['package_name'],
                'duration' => $order['duration'],
                'username' => $credentials['username'] ?? '',
                'password' => $credentials['password'] ?? '',
                'email' => $credentials['email'] ?? '',
                'additional_info' => $credentials['additional_info'] ?? '',
                'order_date' => date('Y-m-d H:i:s')
            ]);
            return $processed['email_body'];
        }
        
        // Fallback to plain text if template not found (shouldn't happen after setup)
        $message = "Hello {$order['customer_name']},\n\nYour {$order['service_name']} subscription is ready!\n\nOrder: {$order['order_reference']}\nPackage: {$order['package_name']}\nDuration: {$order['duration']}\n\n";
        
        if (!empty($credentials['username'])) {
            $message .= "Username: {$credentials['username']}\n";
        }
        if (!empty($credentials['password'])) {
            $message .= "Password: {$credentials['password']}\n";
        }
        if (!empty($credentials['email'])) {
            $message .= "Email: {$credentials['email']}\n";
        }
        if (!empty($credentials['additional_info'])) {
            $message .= "\nAdditional Info: {$credentials['additional_info']}\n";
        }
        
        $message .= "\nThank you for choosing Escostores!";
        
        return $message;
    }
    
    /**
     * Send SMS payment confirmation notification
     */
    private function sendPaymentConfirmationSMS($phone, $order, $amount, $reference) {
        $message = "Hello {$order['customer_name']},\n\n";
        $message .= "Your payment for {$order['service_name']} subscription has been confirmed!\n\n";
        $message .= "Order Reference: {$reference}\n";
        $message .= "Package: {$order['package_name']}\n";
        $message .= "Amount Paid: GHS " . number_format($amount, 2) . "\n\n";
        $message .= "Your order is being processed and credentials will be delivered shortly.\n\n";
        $message .= "Thank you for choosing Escostores!";
        
        try {
            $result = $this->notificationManager->testSMS($phone, $message);
            if ($result) {
                error_log("Subscription Payment Confirmation SMS sent successfully to: $phone");
            } else {
                error_log("Subscription Payment Confirmation SMS failed to: $phone");
            }
            return $result;
        } catch (Exception $e) {
            error_log("Subscription Payment Confirmation SMS failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send Email payment confirmation notification
     */
    private function sendPaymentConfirmationEmail($email, $order, $amount, $reference) {
        $subject = "Payment Confirmed - {$order['service_name']} Subscription - Order #{$reference}";
        
        $message = "<html><body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>";
        $message .= "<div style='max-width: 600px; margin: 0 auto; padding: 20px;'>";
        $message .= "<h2 style='color: #4CAF50;'>Payment Confirmed!</h2>";
        $message .= "<p>Hello {$order['customer_name']},</p>";
        $message .= "<p>Your payment for <strong>{$order['service_name']}</strong> subscription has been successfully confirmed.</p>";
        $message .= "<div style='background-color: #f5f5f5; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        $message .= "<p><strong>Order Reference:</strong> {$reference}</p>";
        $message .= "<p><strong>Service:</strong> {$order['service_name']}</p>";
        $message .= "<p><strong>Package:</strong> {$order['package_name']}</p>";
        $message .= "<p><strong>Duration:</strong> {$order['duration']}</p>";
        $message .= "<p><strong>Amount Paid:</strong> GHS " . number_format($amount, 2) . "</p>";
        $message .= "</div>";
        $message .= "<p>Your order is being processed and credentials will be delivered to you shortly via your preferred delivery method.</p>";
        $message .= "<p>If you have any questions, please contact our support team.</p>";
        $message .= "<p>Thank you for choosing Escostores!</p>";
        $message .= "</div></body></html>";
        
        try {
            $email_sent = $this->notificationManager->sendEmail($email, $subject, $message);
            
            if ($email_sent) {
                error_log("Subscription Payment Confirmation Email sent successfully to: $email");
            } else {
                error_log("Subscription Payment Confirmation Email failed to: $email");
            }
            
            return $email_sent;
        } catch (Exception $e) {
            error_log("Subscription Payment Confirmation Email failed: " . $e->getMessage());
            return false;
        }
    }
}
?>





