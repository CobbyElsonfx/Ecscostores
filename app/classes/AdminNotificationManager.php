<?php
/**
 * Admin Notification Manager Class
 * Handles admin-to-agent notification system
 */

class AdminNotificationManager {
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    /**
     * Send notification to agents/super agents
     */
    public function sendNotification($title, $message, $senderId, $recipientType = 'all', $recipientIds = null, $priority = 'normal', $expiresAt = null) {
        // Validate inputs
        if (empty($title) || empty($message) || empty($senderId)) {
            return ['success' => false, 'message' => 'Title, message, and sender ID are required'];
        }
        
        if (!in_array($recipientType, ['all', 'agents', 'super_agents', 'specific'])) {
            return ['success' => false, 'message' => 'Invalid recipient type'];
        }
        
        if ($recipientType === 'specific' && empty($recipientIds)) {
            return ['success' => false, 'message' => 'Recipient IDs required for specific notifications'];
        }
        
        if (!in_array($priority, ['low', 'normal', 'high', 'urgent'])) {
            $priority = 'normal';
        }
        
        // Prepare recipient IDs for storage
        $recipientIdsJson = null;
        if ($recipientType === 'specific' && is_array($recipientIds)) {
            $recipientIdsJson = json_encode($recipientIds);
        }
        
        // Insert notification
        $stmt = $this->conn->prepare("
            INSERT INTO notifications (title, message, sender_id, sender_type, recipient_type, recipient_ids, priority, expires_at, created_at)
            VALUES (?, ?, ?, 'admin', ?, ?, ?, ?, NOW())
        ");
        
        $stmt->bind_param("ssissss", $title, $message, $senderId, $recipientType, $recipientIdsJson, $priority, $expiresAt);
        
        if ($stmt->execute()) {
            $notificationId = $stmt->insert_id;
            $stmt->close();
            
            // Get recipient count for response
            $recipientCount = $this->getRecipientCount($recipientType, $recipientIds);
            
            return [
                'success' => true, 
                'message' => 'Notification sent successfully',
                'notification_id' => $notificationId,
                'recipient_count' => $recipientCount
            ];
        } else {
            $stmt->close();
            return ['success' => false, 'message' => 'Failed to send notification: ' . mysqli_error($this->conn)];
        }
    }
    
    /**
     * Get notifications for a specific user
     */
    public function getUserNotifications($userId, $userType, $limit = 50, $offset = 0, $unreadOnly = false) {
        $whereClause = "WHERE (n.recipient_type = 'all' OR n.recipient_type = ?";
        $params = [$userType];
        $paramTypes = "s";
        
        if ($userType === 'agent') {
            $whereClause .= " OR n.recipient_type = 'agents'";
        } elseif ($userType === 'super_agent') {
            $whereClause .= " OR n.recipient_type = 'super_agents'";
        }
        
        $whereClause .= " OR (n.recipient_type = 'specific' AND n.recipient_ids LIKE ?))";
        $params[] = '%"' . $userId . '"%';
        $paramTypes .= "s";
        
        if ($unreadOnly) {
            $whereClause .= " AND nr.id IS NULL";
        }
        
        $whereClause .= " AND (n.expires_at IS NULL OR n.expires_at > NOW())";
        
        $sql = "
            SELECT n.*, nr.read_at, nr.id as read_id
            FROM notifications n
            LEFT JOIN notification_reads nr ON n.id = nr.notification_id AND nr.user_id = ?
            $whereClause
            ORDER BY n.priority DESC, n.created_at DESC
            LIMIT ? OFFSET ?
        ";
        
        $params[] = $userId;
        $params[] = $limit;
        $params[] = $offset;
        $paramTypes .= "iii";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($paramTypes, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $notifications = [];
        while ($row = $result->fetch_assoc()) {
            $notifications[] = $row;
        }
        
        $stmt->close();
        return $notifications;
    }
    
    /**
     * Mark notification as read for a user
     */
    public function markAsRead($notificationId, $userId, $userType) {
        // First, check if the notification exists
        $checkNotificationStmt = $this->conn->prepare("SELECT id FROM notifications WHERE id = ?");
        $checkNotificationStmt->bind_param("i", $notificationId);
        $checkNotificationStmt->execute();
        $notificationResult = $checkNotificationStmt->get_result();
        
        if ($notificationResult->num_rows === 0) {
            $checkNotificationStmt->close();
            return ['success' => false, 'message' => 'Notification not found'];
        }
        $checkNotificationStmt->close();
        
        // Check if already read
        $checkStmt = $this->conn->prepare("SELECT id FROM notification_reads WHERE notification_id = ? AND user_id = ?");
        $checkStmt->bind_param("ii", $notificationId, $userId);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        
        if ($result->num_rows > 0) {
            $checkStmt->close();
            return ['success' => true, 'message' => 'Already marked as read'];
        }
        $checkStmt->close();
        
        // Mark as read
        $stmt = $this->conn->prepare("INSERT INTO notification_reads (notification_id, user_id, user_type, read_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("iis", $notificationId, $userId, $userType);
        
        if ($stmt->execute()) {
            $stmt->close();
            return ['success' => true, 'message' => 'Marked as read'];
        } else {
            $stmt->close();
            return ['success' => false, 'message' => 'Failed to mark as read: ' . mysqli_error($this->conn)];
        }
    }
    
    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead($userId, $userType) {
        // Get all unread notifications for this user
        $notifications = $this->getUserNotifications($userId, $userType, 1000, 0, true);
        
        $markedCount = 0;
        foreach ($notifications as $notification) {
            $result = $this->markAsRead($notification['id'], $userId, $userType);
            if ($result['success']) {
                $markedCount++;
            }
        }
        
        return ['success' => true, 'message' => "Marked $markedCount notifications as read"];
    }
    
    /**
     * Get unread notification count for a user
     */
    public function getUnreadCount($userId, $userType) {
        $notifications = $this->getUserNotifications($userId, $userType, 1000, 0, true);
        return count($notifications);
    }
    
    /**
     * Get all notifications (admin view)
     */
    public function getAllNotifications($limit = 50, $offset = 0) {
        $sql = "
            SELECT n.*, 
                   COUNT(nr.id) as read_count,
                   (SELECT COUNT(*) FROM agents WHERE role IN ('agent', 'super_agent')) as total_recipients
            FROM notifications n
            LEFT JOIN notification_reads nr ON n.id = nr.notification_id
            GROUP BY n.id
            ORDER BY n.created_at DESC
            LIMIT ? OFFSET ?
        ";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $notifications = [];
        while ($row = $result->fetch_assoc()) {
            $notifications[] = $row;
        }
        
        $stmt->close();
        return $notifications;
    }
    
    /**
     * Delete notification (admin only)
     */
    public function deleteNotification($notificationId) {
        $stmt = $this->conn->prepare("DELETE FROM notifications WHERE id = ?");
        $stmt->bind_param("i", $notificationId);
        
        if ($stmt->execute()) {
            $stmt->close();
            return ['success' => true, 'message' => 'Notification deleted successfully'];
        } else {
            $stmt->close();
            return ['success' => false, 'message' => 'Failed to delete notification'];
        }
    }
    
    /**
     * Get recipient count for a notification
     */
    private function getRecipientCount($recipientType, $recipientIds = null) {
        $stmt = null;
        
        switch ($recipientType) {
            case 'all':
                $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM agents WHERE role IN ('agent', 'super_agent')");
                break;
            case 'agents':
                $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM agents WHERE role = 'agent'");
                break;
            case 'super_agents':
                $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM agents WHERE role = 'super_agent'");
                break;
            case 'specific':
                if (is_array($recipientIds) && !empty($recipientIds)) {
                    $placeholders = str_repeat('?,', count($recipientIds) - 1) . '?';
                    $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM agents WHERE id IN ($placeholders)");
                    $stmt->bind_param(str_repeat('i', count($recipientIds)), ...$recipientIds);
                } else {
                    return 0;
                }
                break;
            default:
                return 0;
        }
        
        if ($stmt) {
            $stmt->execute();
            $result = $stmt->get_result();
            $count = $result->fetch_assoc()['count'];
            $stmt->close();
            return $count;
        }
        
        return 0;
    }
    
    /**
     * Get agents for recipient selection
     */
    public function getAgents($role = null) {
        $sql = "SELECT id, username, email, role FROM agents WHERE 1=1";
        $params = [];
        $paramTypes = "";
        
        if ($role) {
            $sql .= " AND role = ?";
            $params[] = $role;
            $paramTypes .= "s";
        }
        
        $sql .= " ORDER BY role, username";
        
        $stmt = $this->conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($paramTypes, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        $agents = [];
        while ($row = $result->fetch_assoc()) {
            $agents[] = $row;
        }
        
        $stmt->close();
        return $agents;
    }
    
    /**
     * Get notification statistics
     */
    public function getNotificationStats() {
        $stats = [];
        
        // Total notifications
        $result = mysqli_query($this->conn, "SELECT COUNT(*) as total FROM notifications");
        $stats['total_notifications'] = mysqli_fetch_assoc($result)['total'];
        
        // Unread notifications (across all users)
        $result = mysqli_query($this->conn, "
            SELECT COUNT(DISTINCT n.id) as unread_count
            FROM notifications n
            LEFT JOIN notification_reads nr ON n.id = nr.notification_id
            WHERE nr.id IS NULL AND (n.expires_at IS NULL OR n.expires_at > NOW())
        ");
        $stats['unread_notifications'] = mysqli_fetch_assoc($result)['unread_count'];
        
        // Notifications by priority
        $result = mysqli_query($this->conn, "
            SELECT priority, COUNT(*) as count
            FROM notifications
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY priority
        ");
        $stats['by_priority'] = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $stats['by_priority'][$row['priority']] = $row['count'];
        }
        
        return $stats;
    }
}
?>
