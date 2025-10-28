<?php
// Disable error reporting to prevent JSON corruption
error_reporting(0);
ini_set('display_errors', 0);

session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Get unread notifications count
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = FALSE");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$unread_count = $stmt->get_result()->fetch_assoc()['count'];

// Get recent notifications (last 10)
$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Add navigation URLs to notifications based on type and content
foreach ($notifications as &$notification) {
    $notification['url'] = getNotificationUrl($notification, $user_type);
}

// Mark notifications as read if requested
if (isset($_POST['mark_read']) && $_POST['mark_read'] === 'true') {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = ? AND is_read = FALSE");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
}

// Mark single notification as read if requested
if (isset($_POST['mark_one']) && isset($_POST['id'])) {
    $notification_id = intval($_POST['id']);
    $stmt = $conn->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
    $stmt->bind_param('ii', $notification_id, $user_id);
    $stmt->execute();
}

function getNotificationUrl($notification, $user_type) {
    $title = strtolower($notification['title']);
    $message = strtolower($notification['message']);
    
    // Route based on notification title and user type
    switch ($title) {
        case 'new case assigned':
            return getDashboardUrl($user_type) . '#cases';
            
        case 'new document request':
            if ($user_type === 'client') {
                return 'client_documents.php';
            }
            return getDashboardUrl($user_type) . '#documents';
            
        case 'new schedule created':
        case 'schedule updated':
        case 'appointment scheduled':
        case 'hearing scheduled':
            if ($user_type === 'client') {
                return 'client_schedule.php';
            }
            return getDashboardUrl($user_type) . '#schedule';
            
        case 'new client request':
            if ($user_type === 'employee') {
                return 'employee_request_management.php';
            }
            return getDashboardUrl($user_type);
            
        case 'case status updated':
            return getDashboardUrl($user_type) . '#cases';
            
        case 'document request approved':
        case 'document request rejected':
        case 'document request called':
            if ($user_type === 'client') {
                return 'client_documents.php';
            }
            return getDashboardUrl($user_type) . '#documents';
            
        case 'new message':
        case 'message received':
        case 'message seen':
        case 'unread message':
            return getMessagesUrl($user_type);
            
        case 'account locked':
        case 'password reset':
            return 'profile.php#security';
            
        default:
            // Check message content for additional routing clues
            if (strpos($message, 'case') !== false) {
                return getDashboardUrl($user_type) . '#cases';
            }
            if (strpos($message, 'document') !== false) {
                if ($user_type === 'client') {
                    return 'client_documents.php';
                }
                return getDashboardUrl($user_type) . '#documents';
            }
            if (strpos($message, 'schedule') !== false || strpos($message, 'appointment') !== false) {
                if ($user_type === 'client') {
                    return 'client_schedule.php';
                }
                return getDashboardUrl($user_type) . '#schedule';
            }
            if (strpos($message, 'message') !== false || strpos($message, 'chat') !== false || strpos($message, 'conversation') !== false) {
                return getMessagesUrl($user_type);
            }
            
            return getDashboardUrl($user_type);
    }
}

function getDashboardUrl($user_type) {
    switch ($user_type) {
        case 'admin':
            return 'admin_dashboard.php';
        case 'attorney':
            return 'attorney_dashboard.php';
        case 'client':
            return 'client_dashboard.php';
        case 'employee':
            return 'employee_dashboard.php';
        default:
            return 'login_form.php';
    }
}

function getMessagesUrl($user_type) {
    switch ($user_type) {
        case 'admin':
            return 'admin_messages.php';
        case 'attorney':
            return 'attorney_messages.php';
        case 'client':
            return 'client_messages.php';
        case 'employee':
            return 'employee_messages.php';
        default:
            return 'login_form.php';
    }
}

header('Content-Type: application/json');
echo json_encode([
    'unread_count' => $unread_count,
    'notifications' => $notifications
]);
?> 