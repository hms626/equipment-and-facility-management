<?php
/**
 * Create a notification for a user
 */
function createUserNotification($conn, $user_id, $type, $title, $message, $related_id = null, $related_type = null) {
    $stmt = $conn->prepare("
        INSERT INTO user_notifications 
        (user_id, type, title, message, related_id, related_type, is_read, created_at)
        VALUES (?, ?, ?, ?, ?, ?, 0, NOW())
    ");
    $stmt->bind_param("isssis", $user_id, $type, $title, $message, $related_id, $related_type);
    $result = $stmt->execute();
    $stmt->close();
    return $result;
}

/**
 * Get unread notification count for a user
 */
function getUnreadNotificationCount($conn, $user_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM user_notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return (int)($row['count'] ?? 0);
}

/**
 * Get recent notifications for a user
 */
function getUserNotifications($conn, $user_id, $limit = 10) {
    $notifications = [];
    $stmt = $conn->prepare("
        SELECT id, type, title, message, related_id, related_type, is_read, created_at
        FROM user_notifications
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT ?
    ");
    $stmt->bind_param("ii", $user_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
    $stmt->close();
    return $notifications;
}

/**
 * Mark notification as read
 */
function markNotificationAsRead($conn, $notification_id, $user_id) {
    $stmt = $conn->prepare("UPDATE user_notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notification_id, $user_id);
    $result = $stmt->execute();
    $stmt->close();
    return $result;
}

/**
 * Mark all notifications as read for a user
 */
function markAllNotificationsAsRead($conn, $user_id) {
    $stmt = $conn->prepare("UPDATE user_notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $result = $stmt->execute();
    $stmt->close();
    return $result;
}

