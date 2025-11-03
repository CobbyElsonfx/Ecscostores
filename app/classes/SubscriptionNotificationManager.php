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
        
        // Fallback to default HTML email template
        $service_icon = $this->getServiceIcon($order['service_name']);
        $service_color = $order['service_color'] ?? '#3b82f6';
        
        $html_message = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Your {$order['service_name']} Subscription</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, {$service_color}, {$service_color}cc); color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 8px 8px; }
                .credentials-box { background: #fff; border: 2px solid {$service_color}; padding: 20px; margin: 20px 0; border-radius: 8px; }
                .credential-item { margin: 10px 0; padding: 10px; background: #f8f9fa; border-radius: 4px; }
                .credential-label { font-weight: bold; color: #333; }
                .credential-value { font-family: monospace; color: {$service_color}; font-size: 16px; }
                .footer { text-align: center; margin-top: 30px; color: #666; font-size: 14px; }
                .button { display: inline-block; background: {$service_color}; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>{$service_icon} Your {$order['service_name']} Subscription</h1>
                </div>
                <div class='content'>
                    <p>Hello <strong>{$order['customer_name']}</strong>,</p>
                    
                    <p>Your {$order['service_name']} subscription is ready for use!</p>
                    
                    <div class='credentials-box'>
                        <h3>Subscription Details</h3>
                        <p><strong>Order Reference:</strong> {$order['order_reference']}</p>
                        <p><strong>Service:</strong> {$order['service_name']}</p>
                        <p><strong>Package:</strong> {$order['package_name']}</p>
                        <p><strong>Duration:</strong> {$order['duration']}</p>
                        
                        <h4>Your Credentials:</h4>";
        
        if (!empty($credentials['username'])) {
            $html_message .= "
                        <div class='credential-item'>
                            <div class='credential-label'>Username:</div>
                            <div class='credential-value'>{$credentials['username']}</div>
                        </div>";
        }
        
        if (!empty($credentials['password'])) {
            $html_message .= "
                        <div class='credential-item'>
                            <div class='credential-label'>Password:</div>
                            <div class='credential-value'>{$credentials['password']}</div>
                        </div>";
        }
        
        if (!empty($credentials['email'])) {
            $html_message .= "
                        <div class='credential-item'>
                            <div class='credential-label'>Email:</div>
                            <div class='credential-value'>{$credentials['email']}</div>
                        </div>";
        }
        
        if (!empty($credentials['additional_info'])) {
            $html_message .= "
                        <div class='credential-item'>
                            <div class='credential-label'>Additional Info:</div>
                            <div class='credential-value'>{$credentials['additional_info']}</div>
                        </div>";
        }
        
        $html_message .= "
                    </div>
                    
                    <h3>How to Use Your Subscription:</h3>
                    <ol>
                        <li>Use the credentials provided above to log into your {$order['service_name']} account</li>
                        <li>Enjoy all the premium features included in your package</li>
                        <li>Your subscription is valid for {$order['duration']}</li>
                    </ol>
                    
                    <p><strong>Important Notes:</strong></p>
                    <ul>
                        <li>Keep your credentials safe and don't share them</li>
                        <li>Your subscription is valid for the duration specified</li>
                        <li>Contact support if you encounter any issues</li>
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
    
    /**
     * Get service icon for email
     */
    private function getServiceIcon($service_name) {
        $icons = [
            'Netflix' => '🎬',
            'Apple Music' => '🎵',
            'iCloud' => '☁️',
            'Canva Pro' => '🎨',
            'Snapchat' => '👻',
            'ChatGPT Plus' => '🤖'
        ];
        
        return $icons[$service_name] ?? '📱';
    }
}
?>





