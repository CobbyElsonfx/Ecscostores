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
        
        // Fallback to default HTML email template
        $html_message = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Your WAEC Result Checker Pins</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #10b981, #059669); color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 8px 8px; }
                .pin-box { background: #fff; border: 2px solid #10b981; padding: 20px; margin: 20px 0; border-radius: 8px; text-align: center; }
                .pin-code { font-size: 18px; font-weight: bold; color: #10b981; font-family: monospace; }
                .footer { text-align: center; margin-top: 30px; color: #666; font-size: 14px; }
                .button { display: inline-block; background: #10b981; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🎓 Your WAEC Result Checker Pins</h1>
                </div>
                <div class='content'>
                    <p>Hello <strong>{$customer_name}</strong>,</p>
                    
                    <p>Your WAEC {$exam_type} result checker pins are ready for use!</p>
                    
                    <div class='pin-box'>
                        <h3>Order Details</h3>
                        <p><strong>Order Reference:</strong> {$order_reference}</p>
                        <p><strong>Exam Type:</strong> {$exam_type}</p>
                        <p><strong>Pin Codes:</strong></p>
                        <div class='pin-code'>{$pin_list}</div>
                    </div>
                    
                    <h3>How to Use Your Pins:</h3>
                    <ol>
                        <li>Visit <a href='https://waecdirect.org' target='_blank'>waecdirect.org</a></li>
                        <li>Select your exam type ({$exam_type})</li>
                        <li>Enter your examination number</li>
                        <li>Enter one of the pin codes provided above</li>
                        <li>Click 'Check Result' to view your results</li>
                    </ol>
                    
                    <p><strong>Important Notes:</strong></p>
                    <ul>
                        <li>Each pin can only be used once</li>
                        <li>Keep your pins safe and don't share them</li>
                        <li>Results are available for a limited time</li>
                    </ul>
                    
                    <p>If you have any questions or need assistance, please contact our support team.</p>
                    
                    <p>Thank you for choosing <strong>Escostores</strong>!</p>
                </div>
                <div class='footer'>
                    <p>This is an automated message. Please do not reply to this email.</p>
                    <p>&copy; 2024 Escostores. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>";
        
        return $html_message;
    }
    
}
?>
