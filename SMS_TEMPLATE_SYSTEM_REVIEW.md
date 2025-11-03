# SMS Template System - Dynamic Template Management Review

## Overview
Converted hardcoded SMS templates to a dynamic, database-driven system that allows admins to customize all SMS and email templates used in the system.

## Issues Found

### 1. ❌ CRITICAL: Hardcoded SMS Templates
- **Locations**: 
  - `app/classes/WAECNotificationManager.php` - Hardcoded SMS and Email templates
  - `app/classes/SubscriptionNotificationManager.php` - Hardcoded SMS and Email templates
- **Issue**: Templates are hardcoded in PHP, making it impossible for admins to customize without code changes
- **Risk**: MEDIUM - Business impact: Cannot adapt messaging to customer preferences or business needs
- **Status**: ✅ FIXED

### 2. ⚠️ INCONSISTENT: No Template Management Interface
- **Location**: Admin panel
- **Issue**: No way for admins to view, edit, or manage SMS templates
- **Risk**: MEDIUM - Business impact: Cannot customize messaging
- **Status**: ✅ FIXED

### 3. ✅ FIXED: Missing Template System Infrastructure
- **Location**: Database
- **Issue**: No database table for storing templates
- **Risk**: MEDIUM - Cannot implement dynamic templates
- **Status**: ✅ FIXED

## Solution Implemented

### 1. Database Structure
- Created `sms_templates` table with:
  - `template_type` (unique identifier)
  - `template_name` (human-readable name)
  - `sms_template` (SMS message with placeholders)
  - `email_subject` (Email subject template)
  - `email_template` (HTML email template, optional)
  - `placeholders` (JSON array of available placeholders)
  - `description` (template usage description)
  - `is_active` (enable/disable template)

### 2. Template Manager Class
- Created `app/classes/SMSTemplateManager.php`:
  - `getTemplate($templateType)` - Retrieve template by type
  - `processTemplate($template, $data)` - Replace placeholders with actual data
  - `getAllTemplates()` - List all templates
  - `saveTemplate()` - Save or update template
  - `deleteTemplate()` - Delete template

### 3. Updated Notification Managers
- **WAECNotificationManager.php**:
  - Now uses `SMSTemplateManager` to fetch templates from database
  - Falls back to default hardcoded template if database template not found
  - Supports dynamic placeholders: `{customer_name}`, `{exam_type}`, `{order_reference}`, `{pin_codes}`, `{site_name}`, etc.

- **SubscriptionNotificationManager.php**:
  - Now uses `SMSTemplateManager` to fetch templates from database
  - Falls back to default hardcoded template if database template not found
  - Supports dynamic placeholders: `{customer_name}`, `{service_name}`, `{order_reference}`, `{package_name}`, `{duration}`, `{username}`, `{password}`, etc.

### 4. Admin Management Interface
- Created `admin/pages/sms_templates.php`:
  - List all templates with status indicators
  - Edit existing templates
  - Add new templates
  - Delete templates
  - Enable/disable templates
  - Preview placeholders

- Added to admin menu under "Configuration" dropdown

### 5. Default Templates Created
Setup script (`setup_sms_templates.php`) creates default templates for:
1. **waec_pins** - WAEC result checker pins
2. **subscription_credentials** - Subscription service credentials (Netflix, Apple Music, etc.)
3. **dstv_confirmation** - DSTV subscription confirmation
4. **balance_topup** - Balance top-up confirmation
5. **service_order** - Service order confirmation
6. **payment_confirmation** - Payment confirmation
7. **order_processing** - Order processing notification
8. **order_completed** - Order completed notification

## Available Placeholders

### Common Placeholders (All Templates)
- `{site_name}` - Site name (defaults to "Escostores")
- `{date}` - Current date/time
- `{order_date}` - Order creation date
- `{completion_date}` - Order completion date

### WAEC Templates
- `{customer_name}` - Customer's name
- `{exam_type}` - Exam type (BECE/WASSCE)
- `{order_reference}` - Order reference number
- `{pin_codes}` - Comma-separated pin codes

### Subscription Templates
- `{customer_name}` - Customer's name
- `{service_name}` - Service name (Netflix, Apple Music, etc.)
- `{order_reference}` - Order reference number
- `{package_name}` - Package name
- `{duration}` - Subscription duration
- `{username}` - Account username
- `{password}` - Account password
- `{email}` - Account email
- `{additional_info}` - Additional information
- `{additional_credentials}` - Formatted additional credentials

### DSTV Templates
- `{customer_name}` - Customer's name
- `{package_name}` - DSTV package name
- `{order_reference}` - Order reference number
- `{smartcard_number}` - Smart card number
- `{amount}` - Payment amount
- `{customer_phone}` - Customer phone number

### Balance/Topup Templates
- `{username}` - Username
- `{amount}` - Top-up amount
- `{balance}` - New balance
- `{reference}` - Transaction reference

## Usage

### For Developers
Templates are automatically loaded by notification managers. No code changes needed to use templates.

### For Admins
1. Navigate to **Configuration > SMS Templates** in admin panel
2. Click **Edit** on any template to customize
3. Modify SMS template, email subject, or email HTML as needed
4. Use placeholders in curly braces: `{customer_name}`, `{order_reference}`, etc.
5. Save changes
6. Changes take effect immediately for new notifications

## Files Created/Modified

### New Files
1. `setup_sms_templates.php` - Database setup script
2. `app/classes/SMSTemplateManager.php` - Template management class
3. `admin/pages/sms_templates.php` - Admin management interface
4. `SMS_TEMPLATE_SYSTEM_REVIEW.md` - This documentation

### Modified Files
1. `app/classes/WAECNotificationManager.php` - Uses dynamic templates
2. `app/classes/SubscriptionNotificationManager.php` - Uses dynamic templates
3. `admin/index.php` - Added SMS Templates route
4. `admin/includes/header.php` - Added SMS Templates menu item

## Setup Instructions

1. **Run the setup script**:
   ```bash
   php setup_sms_templates.php
   ```

2. **Access admin panel**:
   - Navigate to Configuration > SMS Templates
   - Review and customize default templates as needed

## Testing

After setup, test templates by:
1. Processing a WAEC order and sending pins
2. Processing a subscription order and sending credentials
3. Verifying SMS/Email content matches template
4. Editing template and re-testing to confirm changes appear

## Future Enhancements

1. Template preview with sample data
2. Template versioning/history
3. A/B testing different templates
4. Multi-language template support
5. Template variables validation
6. Bulk template import/export


