<?php
// Disable error reporting to prevent JSON corruption
error_reporting(0);
ini_set('display_errors', 0);

require_once 'config.php';
require_once 'session_manager.php';

// Check if user is logged in and is a client
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'client') {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated or not a client']);
    exit();
}

$client_id = $_SESSION['user_id'];

// Pagination parameters
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 6;
$offset = ($page - 1) * $per_page;

try {
    // Get total count for pagination
    $count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM client_document_generation WHERE client_id = ?");
    $count_stmt->bind_param('i', $client_id);
    $count_stmt->execute();
    $total_documents = $count_stmt->get_result()->fetch_assoc()['total'];
    $total_pages = ceil($total_documents / $per_page);
    
    // Get client's document submissions with status and pagination
    $stmt = $conn->prepare("
        SELECT 
            id,
            request_id,
            document_type,
            status,
            submitted_at,
            reviewed_at,
            rejection_reason
        FROM client_document_generation 
        WHERE client_id = ?
        ORDER BY submitted_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->bind_param('iii', $client_id, $per_page, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $documents = [];
    while ($row = $result->fetch_assoc()) {
        $documents[] = $row;
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'success',
        'documents' => $documents,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $per_page,
            'total_documents' => $total_documents,
            'total_pages' => $total_pages,
            'has_next' => $page < $total_pages,
            'has_prev' => $page > 1
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Error fetching client document status: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to fetch document status'
    ]);
}
?>
