<?php
// WAEC Notification Manager - Uses existing NotificationManager for SMS/Email
class WAECNotificationManager {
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
     * Send WAEC pins to customer via SMS and/or Email
     */
    public function sendPinsToCustomer($order_id, $pins, $delivery_method = 'both') {
        // Get order details
        $order = $this->getOrderDetails($order_id);
        if (!$order) {
            return false;
        }
        
        $success = true;
        
        // Send SMS if requested
        if ($delivery_method === 'sms' || $delivery_method === 'both') {
            $sms_sent = $this->sendSMS($order['customer_phone'], $order['customer_name'], $order['exam_type'], $pins, $order['order_reference']);
            if (!$sms_sent) {
                $success = false;
            }
        }
        
        // Send Email if requested
        if ($delivery_method === 'email' || $delivery_method === 'both') {
            $email_sent = $this->sendEmail($order['customer_email'], $order['customer_name'], $order['exam_type'], $pins, $order['order_reference']);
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
        $stmt = $this->conn->prepare("SELECT * FROM waec_orders WHERE id = ?");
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
    private function sendSMS($phone, $customer_name, $exam_type, $pins, $order_reference) {
        // Create SMS message
        $message = $this->createSMSMessage($customer_name, $exam_type, $pins, $order_reference);
        
        // Use the existing NotificationManager's SMS functionality
        // We'll use the testSMS method which is designed for direct SMS sending
        try {
            $result = $this->notificationManager->testSMS($phone, $message);
            return $result;
        } catch (Exception $e) {
            error_log("WAEC SMS sending failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send Email notification using existing NotificationManager
     */
    private function sendEmail($email, $customer_name, $exam_type, $pins, $order_reference) {
        // Get template for email subject
        $template = $this->templateManager->getTemplate('waec_pins');
        if ($template && !empty($template['email_subject'])) {
            $processed = $this->templateManager->processTemplate($template, [
                'customer_name' => $customer_name,
                'exam_type' => $exam_type,
                'order_reference' => $order_reference,
                'order_date' => date('Y-m-d H:i:s')
            ]);
            $subject = $processed['email_subject'];
        } else {
            $subject = "Your WAEC Result Checker Pins - Order #{$order_reference}";
        }
        
        $message = $this->createEmailMessage($customer_name, $exam_type, $pins, $order_reference);
        
        // Use the existing NotificationManager's email functionality
        try {
            $email_sent = $this->notificationManager->sendEmail($email, $subject, $message);
            
            if ($email_sent) {
                error_log("WAEC Email sent successfully to: $email");
            } else {
                error_log("WAEC Email sending failed to: $email");
            }
            
            return $email_sent;
        } catch (Exception $e) {
            error_log("WAEC Email sending failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create SMS message using dynamic template
     */
    private function createSMSMessage($customer_name, $exam_type, $pins, $order_reference) {
        $pin_list = is_array($pins) ? implode(', ', $pins) : $pins;
        
        // Get template from database
        $template = $this->templateManager->getTemplate('waec_pins');
        
        if ($template) {
            // Use dynamic template
            $processed = $this->templateManager->processTemplate($template, [
                'customer_name' => $customer_name,
                'exam_type' => $exam_type,
                'order_reference' => $order_reference,
                'pin_codes' => $pin_list,
                'order_date' => date('Y-m-d H:i:s')
            ]);
            return $processed['sms'];
        } else {
            // Fallback to default if template not found
            $message = "Hello {$customer_name},\n\n";
            $message .= "Your WAEC {$exam_type} result checker pins are ready!\n\n";
            $message .= "Order Reference: {$order_reference}\n";
            $message .= "Pin Codes: {$pin_list}\n\n";
            $message .= "Visit waecdirect.org to check your results.\n\n";
            $message .= "Thank you for choosing Escostores!";
            return $message;
        }
    }
    
    /**
     * Create Email message using dynamic template
     */
    private function createEmailMessage($customer_name, $exam_type, $pins, $order_reference) {
        $pin_list = is_array($pins) ? implode(', ', $pins) : $pins;
        
        // Get template from database
        $template = $this->templateManager->getTemplate('waec_pins');
        
        if ($template && !empty($template['email_template'])) {
            // Use dynamic email template
            $processed = $this->templateManager->processTemplate($template, [
                'customer_name' => $customer_name,
                'exam_type' => $exam_type,
                'order_reference' => $order_reference,
                'pin_codes' => $pin_list,
                'order_date' => date('Y-m-d H:i:s')
            ]);
            return $processed['email_body'];
        }
        
        // Fallback to plain text if template not found (shouldn't happen after setup)
        return "Hello {$customer_name},\n\nYour WAEC {$exam_type} result checker pins are ready!\n\nOrder Reference: {$order_reference}\nPin Codes: {$pin_list}\n\nVisit waecdirect.org to check your results.\n\nThank you for choosing Escostores!";
    }
    
}
?>
