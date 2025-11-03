<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config.php';
require_once '../app/classes/AdminNotificationManager.php';

// Set JSON header
header('Content-Type: application/json');

// Debug session data
error_log("API Debug - Session data: " . print_r($_SESSION, true));

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Session not found', 'session_data' => $_SESSION]);
    exit;
}

// Validate user role
if (!in_array($_SESSION['role'], ['agent', 'super_agent'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$notificationManager = new AdminNotificationManager($conn);

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
        exit;
    }
    
    $action = $input['action'] ?? '';
    
    switch ($action) {
        case 'mark_read':
            $notificationId = intval($input['notification_id'] ?? 0);
            if ($notificationId <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid notification ID']);
                exit;
            }
            
            $result = $notificationManager->markAsRead($notificationId, $user_id, $role);
            if ($result['success']) {
                // Get updated counts
                $unreadCount = $notificationManager->getUnreadCount($user_id, $role);
                $notifications = $notificationManager->getUserNotifications($user_id, $role, 5, 0, true);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Notification marked as read',
                    'unread_count' => $unreadCount,
                    'notifications' => $notifications
                ]);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => $result['message']]);
            }
            break;
            
        case 'mark_all_read':
            $result = $notificationManager->markAllAsRead($user_id, $role);
            if ($result['success']) {
                // Get updated counts
                $unreadCount = $notificationManager->getUnreadCount($user_id, $role);
                $notifications = $notificationManager->getUserNotifications($user_id, $role, 5, 0, true);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'All notifications marked as read',
                    'unread_count' => $unreadCount,
                    'notifications' => $notifications
                ]);
            } else {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => $result['message']]);
            }
            break;
            
        case 'get_count':
            $unreadCount = $notificationManager->getUnreadCount($user_id, $role);
            echo json_encode([
                'success' => true,
                'unread_count' => $unreadCount
            ]);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
