<?php
/**
 * SMS Template Manager
 * Manages dynamic SMS and Email templates from database
 */
class SMSTemplateManager {
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    /**
     * Get template by type
     */
    public function getTemplate($templateType) {
        $stmt = $this->conn->prepare("SELECT * FROM sms_templates WHERE template_type = ? AND is_active = 1 LIMIT 1");
        $stmt->bind_param("s", $templateType);
        $stmt->execute();
        $result = $stmt->get_result();
        $template = $result->fetch_assoc();
        $stmt->close();
        
        return $template;
    }
    
    /**
     * Process template with data replacements
     */
    public function processTemplate($template, $data = []) {
        if (!$template) {
            return null;
        }
        
        // Default replacements
        $replacements = [
            '{site_name}' => 'Escostores',
            '{date}' => date('Y-m-d H:i:s'),
            '{order_date}' => date('Y-m-d H:i:s'),
            '{completion_date}' => date('Y-m-d H:i:s'),
        ];
        
        // Add custom data replacements
        foreach ($data as $key => $value) {
            $replacements['{' . $key . '}'] = $value ?? '';
        }
        
        // Process SMS template
        $processedSMS = $template['sms_template'];
        foreach ($replacements as $placeholder => $value) {
            $processedSMS = str_replace($placeholder, $value, $processedSMS);
        }
        
        // Process email subject
        $processedEmailSubject = $template['email_subject'] ?? '';
        if ($processedEmailSubject) {
            foreach ($replacements as $placeholder => $value) {
                $processedEmailSubject = str_replace($placeholder, $value, $processedEmailSubject);
            }
        }
        
        // Process email template (if exists, else use SMS as fallback)
        $processedEmailBody = $template['email_template'] ?? $processedSMS;
        if ($processedEmailBody && $processedEmailBody !== $processedSMS) {
            foreach ($replacements as $placeholder => $value) {
                $processedEmailBody = str_replace($placeholder, htmlspecialchars($value), $processedEmailBody);
            }
        }
        
        return [
            'sms' => $processedSMS,
            'email_subject' => $processedEmailSubject,
            'email_body' => $processedEmailBody
        ];
    }
    
    /**
     * Get all templates
     */
    public function getAllTemplates() {
        $stmt = $this->conn->prepare("SELECT * FROM sms_templates ORDER BY template_name ASC");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $templates = [];
        while ($row = $result->fetch_assoc()) {
            $templates[] = $row;
        }
        $stmt->close();
        
        return $templates;
    }
    
    /**
     * Save or update template
     */
    public function saveTemplate($templateType, $templateName, $smsTemplate, $emailSubject = null, $emailTemplate = null, $placeholders = null, $description = null, $isActive = 1) {
        $stmt = $this->conn->prepare("
            INSERT INTO sms_templates (
                template_type, template_name, sms_template, email_subject, 
                email_template, placeholders, description, is_active
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                template_name = VALUES(template_name),
                sms_template = VALUES(sms_template),
                email_subject = VALUES(email_subject),
                email_template = VALUES(email_template),
                placeholders = VALUES(placeholders),
                description = VALUES(description),
                is_active = VALUES(is_active),
                updated_at = NOW()
        ");
        
        $stmt->bind_param(
            "sssssssi",
            $templateType,
            $templateName,
            $smsTemplate,
            $emailSubject,
            $emailTemplate,
            $placeholders,
            $description,
            $isActive
        );
        
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
    }
    
    /**
     * Delete template
     */
    public function deleteTemplate($templateId) {
        $stmt = $this->conn->prepare("DELETE FROM sms_templates WHERE id = ?");
        $stmt->bind_param("i", $templateId);
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
    }
    
    /**
     * Get available placeholders for a template type
     */
    public function getPlaceholders($templateType) {
        $template = $this->getTemplate($templateType);
        if ($template && $template['placeholders']) {
            return json_decode($template['placeholders'], true);
        }
        return [];
    }
}


