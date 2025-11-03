<?php
/**
 * User Dashboard Router
 * Central routing system for agents and super agents
 */

session_start();
require_once 'config.php';
require_once 'config_api.php';
require_once 'app/classes/ExternalAPIService.php';
require_once 'app/classes/BalanceHistory.php';
require_once 'app/classes/AdminNotificationManager.php';
use App\classes\BalanceHistory;

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$sessionRole = isset($_SESSION['role']) ? $_SESSION['role'] : null;

// Role-based access control - allow agent, super_agent, and customer
if (!in_array($sessionRole, ['agent', 'super_agent', 'customer'])) {
    header('Location: login.php');
    exit();
}

// Get user information using secure database methods
use App\classes\Database;

$result = Database::preparedQuery("SELECT username, email, balance, role FROM agents WHERE id = ?", [$user_id], 'i');
if ($result['success'] && !empty($result['data'])) {
    $user = $result['data'][0];
    $balance = isset($user['balance']) ? $user['balance'] : 0;
    $username = isset($user['username']) ? $user['username'] : 'Unknown';
    $user_email = isset($user['email']) ? $user['email'] : '';
    $role = isset($user['role']) ? $user['role'] : $sessionRole;
} else {
    // Handle error case
    error_log("Failed to get user information: " . ($result['error'] ?? 'Unknown error'));
    header('Location: logout.php');
    exit();
}

// Initialize notification manager and get notifications for header display
$notificationManager = new AdminNotificationManager($conn);
$notifications = $notificationManager->getUserNotifications($user_id, $role, 5, 0, true);
$unreadCount = $notificationManager->getUnreadCount($user_id, $role);

// Debug: Log notification data (remove in production)
error_log("User ID: $user_id, Role: $role, Unread Count: $unreadCount, Notifications: " . count($notifications));

// Initialize minimum top-up manager for all pages
require_once 'app/classes/MinimumTopupManager.php';
$minimumTopupManager = new MinimumTopupManager($conn);
$minimumTopupConfig = $minimumTopupManager->getMinimumTopupConfig();
$minimumTopupAmount = $minimumTopupConfig['is_active'] ? floatval($minimumTopupConfig['minimum_amount']) : 1.00;
$isMinimumTopupEnabled = $minimumTopupConfig['is_active'] == 1;

// Get payment configuration for manual top-up instructions (for modal)
require_once 'app/classes/PaymentConfig.php';
$paymentConfig = new PaymentConfig($conn);
$paymentPhone = $paymentConfig->getPaymentPhone();
$paymentName = $paymentConfig->getPaymentName();

// Get user phone for top-up
$user_phone = '';
$result_phone = Database::preparedQuery("SELECT phone FROM agents WHERE id = ?", [$user_id], 'i');
if ($result_phone['success'] && !empty($result_phone['data'])) {
    $user_phone = $result_phone['data'][0]['phone'] ?? '';
}

// Get the page to display
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Define allowed pages based on role
$allowedPages = [
    'dashboard' => true,
    'profile' => true,
    'balance_history' => true,
    'api_keys' => true,
    'change_password' => true,
    'today_orders' => true
];

// Validate page access
if (!isset($allowedPages[$page])) {
    $page = 'dashboard';
}

// Set page title and description
$pageTitles = [
    'dashboard' => ($role === 'super_agent' ? 'Super Agent Dashboard' : ($role === 'customer' ? 'Customer Dashboard' : 'Agent Dashboard')),
    'profile' => 'Profile Management',
    'balance_history' => 'Balance History',
    'api_keys' => 'API Keys',
    'change_password' => 'Change Password',
    'today_orders' => 'Today\'s Orders'
];

$pageTitle = $pageTitles[$page] ?? 'Dashboard';
$pageDescription = "Escostores $pageTitle - Professional data bundle management platform";

// Include the header
include 'includes/user_header.php';

// Include the appropriate page content
$pageFile = "pages/user_$page.php";
if (file_exists($pageFile)) {
    include $pageFile;
} else {
    // Fallback to dashboard if page doesn't exist
    include 'pages/user_dashboard.php';
}

// Include the footer
include 'includes/user_footer.php';
?>
