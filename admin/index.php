<?php
session_start();
require_once '../config.php';
require_once '../app/classes/AdminAuth.php';

$adminAuth = new AdminAuth($conn);

// Check admin authentication
if (!$adminAuth->isAuthenticated()) {
    header("Location: admin_login.php");
    exit();
}

// Get the page parameter
$page = $_GET['page'] ?? 'dashboard';

// Handle delete agent action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $agentId = (int) $_GET['id'];
    
    // Delete the agent
    $stmt = mysqli_prepare($conn, "DELETE FROM agents WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $agentId);
    mysqli_stmt_execute($stmt);
    
    // Check if any row was deleted
    if (mysqli_stmt_affected_rows($stmt) > 0) {
        // Log the deletion
        error_log("Agent deleted: ID " . $agentId . " by admin " . $_SESSION['admin_username']);
        
        // Redirect back to dashboard with success message
        header("Location: index.php?page=dashboard&deleted=1");
        exit();
    } else {
        // Redirect with error message
        header("Location: index.php?page=dashboard&error=agent_not_found");
        exit();
    }
    
    mysqli_stmt_close($stmt);
}

// Define allowed pages
$allowedPages = [
    'dashboard' => 'Admin Dashboard',
    'orders' => 'Order Processing',
    'orders_management' => 'Order Processing (Detailed)',
    'all_orders' => 'All Orders',
    'complaints' => 'Complaints Management',
    'analytics' => 'Revenue Analytics',
    'sales_analytics' => 'Revenue Analytics (Detailed)',
    'monitor' => 'Status Monitor',
    'order_status_monitor' => 'Order Status Monitor',
    'balance_history' => 'Transaction History',
    'balance_history_admin' => 'Transaction History (Admin)',
    'deposits' => 'Agent Transactions',
    'pricing' => 'Pricing Configuration',
    'payment_config' => 'Payment Settings',
    'minimum_topup_config'=> 'Top-up Limits',
    'api_config' => 'API Settings',
    'api_keys' => 'API Access Keys',
    'notifications' => 'Alert Settings',
    'notification_management' => 'Alert Settings (Detailed)',
    'user_activity' => 'User Sessions',
    'account_management' => 'User Accounts',
    'password_management' => 'Security Settings',
    'profile' => 'Admin Profile',
    'api_error_logs' => 'System Logs',
    'data_integration' => 'Data Sync Configuration',
    'services_management' => 'Services Management',
    'waec_management' => 'WAEC Pins Management',
    'waec_orders_history' => 'WAEC Orders History',
    'dstv_orders_history' => 'DSTV Orders History',
    'dstv_packages_management' => 'DSTV Packages Management',
    'registration_fees_management' => 'Registration Fees Management',
    'subscription_orders_unified' => 'Subscription Orders Management',
    'subscription_credentials_management' => 'Subscription Credentials Management',
    'subscription_orders_history' => 'Subscription Orders History (Legacy)',
    'subscription_management' => 'Subscription Management (Legacy)',
    'afa_management' => 'AFA Management',
    'afa_settings' => 'AFA Settings',
    'sms_templates' => 'SMS Templates',
    'pending_registrations_management' => 'Pending Registrations Management'
];

// Validate page parameter
if (!array_key_exists($page, $allowedPages)) {
    $page = 'dashboard';
}

// Set page title and description
$page_title = $allowedPages[$page];
$page_description = 'Manage and monitor your Escostores platform';

// Include the header
include 'includes/header.php';

// Include the appropriate page content
switch ($page) {
    case 'dashboard':
        include 'pages/admin_dashboard.php';
        break;
    case 'orders':
    case 'orders_management':
        include 'pages/orders_management.php';
        break;
    case 'all_orders':
        include 'pages/all_orders.php';
        break;
    case 'complaints':
        include 'pages/complaints_management.php';
        break;
    case 'analytics':
    case 'sales_analytics':
        include 'pages/sales_analytics.php';
        break;
    case 'balance_history':
    case 'balance_history_admin':
        include 'pages/balance_history_admin.php';
        break;
    case 'deposits':
        // You can create a deposits page or redirect to existing functionality
        include 'pages/records.php';
        break;
    case 'pricing':
        // You can create a pricing page or redirect to existing functionality
        include 'pages/agent_pricing.php'; // Updated to agent_pricing.php
        break;
    case 'payment_config':
        include 'pages/payment_config.php'; // Updated to payment_config.php
        break;
    case 'minimum_topup_config':
        include 'pages/minimum_topup_config.php';
        break;
    case 'api_config':
        include 'pages/api_config.php';
        break;
    case 'api_keys':
        include 'pages/api_keys_management.php';
        break;
    case 'notifications':
    case 'notification_management':
        include 'pages/notification_management.php';
        break;
    case 'user_activity':
        include 'pages/user_login_activity.php';
        break;
    case 'account_management':
        include 'pages/account_management.php';
        break;
    case 'password_management':
        include 'pages/password_management.php';
        break;
    case 'profile':
        include 'pages/admin_profile.php';
        break;
    case 'api_error_logs':
        include 'pages/api_error_logs.php';
        break;
    case 'data_integration':
        include 'pages/data_integration_config.php';
        break;
    case 'services_management':
        include 'pages/services_management.php';
        break;
    case 'waec_management':
        include 'pages/waec_management.php';
        break;
    case 'waec_orders_history':
        include 'pages/waec_orders_history.php';
        break;
    case 'dstv_orders_history':
        include 'pages/dstv_orders_history.php';
        break;
    case 'dstv_packages_management':
        include 'pages/dstv_packages_management.php';
        break;
    case 'registration_fees_management':
        include 'pages/registration_fees_management.php';
        break;
    case 'subscription_orders_unified':
        include 'pages/subscription_orders_unified.php';
        break;
    case 'subscription_credentials_management':
        include 'pages/subscription_credentials_management.php';
        break;
    case 'subscription_orders_history':
        include 'pages/subscription_orders_history.php';
        break;
    case 'subscription_management':
        include 'pages/subscription_management.php';
        break;
    case 'afa_management':
        include 'pages/afa_management.php';
        break;
    case 'afa_settings':
        include 'pages/afa_settings.php';
        break;
    case 'sms_templates':
        include 'pages/sms_templates.php';
        break;
    case 'pending_registrations_management':
        include 'pages/pending_registrations_management.php';
        break;
    default:
        include 'pages/admin_dashboard.php';
        break;
}

// Include the footer
include 'includes/footer.php';
?>
