<?php
require_once '../config.php';
require_once '../app/classes/AdminAuth.php';
require_once '../app/classes/SMSTemplateManager.php';

$adminAuth = new AdminAuth($conn);
$adminAuth->requireAuth('admin_login.php');

$templateManager = new SMSTemplateManager($conn);

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'save_template':
                $templateType = trim($_POST['template_type']);
                $templateName = trim($_POST['template_name']);
                $smsTemplate = trim($_POST['sms_template']);
                $emailSubject = trim($_POST['email_subject'] ?? '');
                $emailTemplate = trim($_POST['email_template'] ?? '');
                $placeholders = trim($_POST['placeholders'] ?? '');
                $description = trim($_POST['description'] ?? '');
                $isActive = isset($_POST['is_active']) ? 1 : 0;
                
                // Convert placeholders string to JSON array if it's a string
                if (!empty($placeholders) && !is_array($placeholders)) {
                    // Parse comma-separated placeholders
                    $placeholderArray = array_map('trim', explode(',', $placeholders));
                    $placeholders = json_encode($placeholderArray);
                } elseif (is_array($placeholders)) {
                    $placeholders = json_encode($placeholders);
                }
                
                $result = $templateManager->saveTemplate(
                    $templateType,
                    $templateName,
                    $smsTemplate,
                    $emailSubject ?: null,
                    $emailTemplate ?: null,
                    $placeholders ?: null,
                    $description ?: null,
                    $isActive
                );
                
                if ($result) {
                    $message = 'Template saved successfully!';
                    $messageType = 'success';
                } else {
                    $message = 'Failed to save template.';
                    $messageType = 'error';
                }
                break;
                
            case 'delete_template':
                $templateId = intval($_POST['template_id']);
                $result = $templateManager->deleteTemplate($templateId);
                
                if ($result) {
                    $message = 'Template deleted successfully!';
                    $messageType = 'success';
                } else {
                    $message = 'Failed to delete template.';
                    $messageType = 'error';
                }
                break;
        }
    }
}

// Get all templates
$templates = $templateManager->getAllTemplates();

// Get template for editing if provided
$editTemplate = null;
if (isset($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    foreach ($templates as $template) {
        if ($template['id'] == $editId) {
            $editTemplate = $template;
            break;
        }
    }
}
?>

<div class="container mx-auto px-4 py-8">
    <!-- Header -->
    <div class="flex justify-between items-center mb-8">
        <div>
            <h1 class="text-3xl font-bold text-white mb-2">SMS Templates Management</h1>
            <p class="text-slate-300">Customize SMS and Email templates for all services</p>
        </div>
        <?php if (!$editTemplate): ?>
        <button onclick="showAddTemplateModal()" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors">
            <i class="fas fa-plus mr-2"></i>Add Template
        </button>
        <?php endif; ?>
    </div>

    <!-- Messages -->
    <?php if ($message): ?>
    <div class="mb-6 p-4 rounded-lg <?php echo $messageType === 'success' ? 'bg-green-900/30 text-green-300 border border-green-500/30' : 'bg-red-900/30 text-red-300 border border-red-500/30'; ?>">
        <i class="fas <?php echo $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> mr-2"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>

    <!-- Templates List -->
    <div class="bg-slate-800 rounded-xl shadow-lg border border-slate-700 overflow-hidden">
        <div class="p-6 border-b border-slate-700">
            <h2 class="text-xl font-semibold text-white">Available Templates</h2>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-slate-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase">Template Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-slate-300 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-700">
                    <?php if (empty($templates)): ?>
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-slate-400">
                            <i class="fas fa-inbox text-4xl mb-4"></i>
                            <p>No templates found. Run setup_sms_templates.php to create default templates.</p>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($templates as $template): ?>
                        <tr class="hover:bg-slate-700/50 transition-colors">
                            <td class="px-6 py-4 text-white">
                                <div class="font-medium"><?= htmlspecialchars($template['template_name']) ?></div>
                                <?php if ($template['description']): ?>
                                <div class="text-sm text-slate-400 mt-1"><?= htmlspecialchars($template['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs font-medium bg-blue-900/30 text-blue-300 rounded"><?= htmlspecialchars($template['template_type']) ?></span>
                            </td>
                            <td class="px-6 py-4">
                                <?php if ($template['is_active']): ?>
                                <span class="px-2 py-1 text-xs font-medium bg-green-900/30 text-green-300 rounded">Active</span>
                                <?php else: ?>
                                <span class="px-2 py-1 text-xs font-medium bg-red-900/30 text-red-300 rounded">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4">
                                <a href="index.php?page=sms_templates&edit=<?= $template['id'] ?>" class="text-blue-400 hover:text-blue-300 mr-4">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this template?')">
                                    <input type="hidden" name="action" value="delete_template">
                                    <input type="hidden" name="template_id" value="<?= $template['id'] ?>">
                                    <button type="submit" class="text-red-400 hover:text-red-300">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Edit/Add Template Form -->
    <?php if ($editTemplate || isset($_GET['add'])): ?>
    <div class="mt-8 bg-slate-800 rounded-xl shadow-lg border border-slate-700 p-6">
        <h2 class="text-2xl font-bold text-white mb-6">
            <?= $editTemplate ? 'Edit Template' : 'Add New Template' ?>
        </h2>
        
        <form method="POST" class="space-y-6">
            <input type="hidden" name="action" value="save_template">
            <?php if ($editTemplate): ?>
            <input type="hidden" name="template_type" value="<?= htmlspecialchars($editTemplate['template_type']) ?>">
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Template Type *</label>
                    <?php if ($editTemplate): ?>
                    <input type="text" value="<?= htmlspecialchars($editTemplate['template_type']) ?>" class="w-full bg-slate-700 border border-slate-600 rounded-lg px-3 py-2 text-white" disabled>
                    <p class="text-xs text-slate-400 mt-1">Template type cannot be changed</p>
                    <?php else: ?>
                    <input type="text" name="template_type" required class="w-full bg-slate-700 border border-slate-600 rounded-lg px-3 py-2 text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="e.g., waec_pins, subscription_credentials">
                    <p class="text-xs text-slate-400 mt-1">Unique identifier (lowercase, use underscores)</p>
                    <?php endif; ?>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Template Name *</label>
                    <input type="text" name="template_name" required value="<?= htmlspecialchars($editTemplate['template_name'] ?? '') ?>" class="w-full bg-slate-700 border border-slate-600 rounded-lg px-3 py-2 text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="e.g., WAEC Result Checker Pins">
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">SMS Template *</label>
                <textarea name="sms_template" required rows="8" class="w-full bg-slate-700 border border-slate-600 rounded-lg px-3 py-2 text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent font-mono text-sm" placeholder="Enter SMS message template with placeholders like {customer_name}, {order_reference}, etc."><?= htmlspecialchars($editTemplate['sms_template'] ?? '') ?></textarea>
                <p class="text-xs text-slate-400 mt-1">Use placeholders: {customer_name}, {order_reference}, {site_name}, etc.</p>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">Email Subject</label>
                <input type="text" name="email_subject" value="<?= htmlspecialchars($editTemplate['email_subject'] ?? '') ?>" class="w-full bg-slate-700 border border-slate-600 rounded-lg px-3 py-2 text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Email subject template">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">Email Template (HTML)</label>
                <textarea name="email_template" rows="12" class="w-full bg-slate-700 border border-slate-600 rounded-lg px-3 py-2 text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent font-mono text-sm" placeholder="Enter HTML email template (optional)"><?= htmlspecialchars($editTemplate['email_template'] ?? '') ?></textarea>
                <p class="text-xs text-slate-400 mt-1">Optional: HTML email template. If not provided, SMS template will be used for email.</p>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">Available Placeholders</label>
                <input type="text" name="placeholders" value="<?= htmlspecialchars($editTemplate['placeholders'] ?? '') ?>" class="w-full bg-slate-700 border border-slate-600 rounded-lg px-3 py-2 text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Comma-separated: {customer_name}, {order_reference}, etc.">
                <p class="text-xs text-slate-400 mt-1">List of available placeholders (for documentation purposes)</p>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">Description</label>
                <textarea name="description" rows="2" class="w-full bg-slate-700 border border-slate-600 rounded-lg px-3 py-2 text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Template description"><?= htmlspecialchars($editTemplate['description'] ?? '') ?></textarea>
            </div>
            
            <div>
                <label class="flex items-center">
                    <input type="checkbox" name="is_active" <?= ($editTemplate['is_active'] ?? 1) ? 'checked' : '' ?> class="mr-2">
                    <span class="text-slate-300">Active</span>
                </label>
            </div>
            
            <div class="flex justify-end space-x-3">
                <a href="index.php?page=sms_templates" class="px-6 py-2 border border-slate-600 text-slate-300 rounded-lg hover:bg-slate-700 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-save mr-2"></i>Save Template
                </button>
            </div>
        </form>
    </div>
    <?php endif; ?>
</div>

<script>
function showAddTemplateModal() {
    window.location.href = 'index.php?page=sms_templates&add=1';
}
</script>


